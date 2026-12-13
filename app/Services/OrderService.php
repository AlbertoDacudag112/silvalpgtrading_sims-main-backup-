<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Cylinder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(protected StockService $stock) {}

    private function nextOrderCode(): string
    {
        $highest = 0;

        foreach (Order::where('order_code', 'like', 'ORD-%')->pluck('order_code') as $orderCode) {
            $suffix = substr((string) $orderCode, 4);
            if (ctype_digit($suffix)) {
                $highest = max($highest, (int) $suffix);
            }
        }

        if ($highest >= 999) {
            throw ValidationException::withMessages([
                'order_code' => 'The order number range ORD-001 through ORD-999 is full.',
            ]);
        }

        return 'ORD-' . str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Create an order with line items, enforcing the business's pricing & stock rules:
     *  - Customer WITH an empty cylinder to exchange -> pays gas price only.
     *  - Customer WITHOUT a cylinder -> pays gas price + the linked cylinder price.
     *  - Payment method is cash or gcash ONLY, paid in full — no partial/down payment ever.
     *  - Stock is deducted immediately since an order = a confirmed sale in this business.
     *
     * $customerData = ['first_name' => ..., 'last_name' => ..., 'phone' => ..., 'address' => ...]
     */
    public function createOrder(
        array $customerData,
        array $items,
        ?string $deliveryAddress,
        string $paymentMethod,
        int $createdBy,
        ?string $notes = null,
        string $fulfillmentType = 'delivery',
        ?string $scheduledDeliveryDate = null
    ): Order {
        if (! in_array($paymentMethod, ['cash', 'gcash'], true)) {
            throw ValidationException::withMessages(['payment_method' => 'Only Cash or GCash payment is accepted.']);
        }

        if (! in_array($fulfillmentType, ['delivery', 'pickup'], true)) {
            throw ValidationException::withMessages(['fulfillment_type' => 'Choose delivery or pickup.']);
        }

        $order = DB::transaction(function () use ($customerData, $items, $deliveryAddress, $paymentMethod, $createdBy, $notes, $fulfillmentType, $scheduledDeliveryDate) {
            $customer = $this->findOrCreateCustomer($customerData);

            $subtotal = 0;
            $cylinderFeeTotal = 0;
            $lineItems = [];
            $reservedGas = [];

            foreach ($items as $item) {
                /** @var Product $product */
                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $qty = (int) $item['quantity'];
                $hasOwnCylinder = (bool) ($item['has_own_cylinder'] ?? true);

                if ($qty < 1) {
                    throw ValidationException::withMessages(['quantity' => 'Quantity must be at least 1.']);
                }

                $gasQuantity = ($reservedGas[$product->id] ?? 0) + $qty;
                if ($product->current_stock < $gasQuantity) {
                    throw ValidationException::withMessages([
                        'stock' => "Insufficient stock for {$product->name}. Available: {$product->current_stock}.",
                    ]);
                }
                $reservedGas[$product->id] = $gasQuantity;

                $cylinder = Cylinder::query()
                    ->where('id', $product->cylinder_id)
                    ->where('is_active', true)
                    ->first();

                if (! $hasOwnCylinder && ! $cylinder) {
                    throw ValidationException::withMessages([
                        'cylinder' => "No active cylinder is configured for {$product->name}.",
                    ]);
                }

                $unitCylinderFee = $hasOwnCylinder ? 0 : $cylinder->price;

                $subtotal += $product->gas_price * $qty;
                $cylinderFeeTotal += $unitCylinderFee * $qty;

                $lineItems[] = [
                    'product' => $product,
                    'quantity' => $qty,
                    'has_own_cylinder' => $hasOwnCylinder,
                    'unit_gas_price' => $product->gas_price,
                    'unit_cylinder_fee' => $unitCylinderFee,
                ];
            }

            $order = Order::create([
                'order_code' => $this->nextOrderCode(),
                'customer_id' => $customer->id,
                'order_date' => now()->toDateString(),
                'fulfillment_type' => $fulfillmentType,
                'scheduled_delivery_date' => $fulfillmentType === 'delivery' ? $scheduledDeliveryDate : null,
                'delivery_address' => $fulfillmentType === 'pickup' ? null : $deliveryAddress,
                'subtotal' => $subtotal,
                'cylinder_fee_total' => $cylinderFeeTotal,
                'payment_method' => $paymentMethod,
                'payment_status' => 'not_paid',
                'paid_at' => null,
                'status' => 'pending',
                'created_by' => $createdBy,
                'notes' => $notes,
            ]);

            foreach ($lineItems as $li) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $li['product']->id,
                    'quantity' => $li['quantity'],
                    'has_own_cylinder' => $li['has_own_cylinder'],
                    'unit_gas_price' => $li['unit_gas_price'],
                    'unit_cylinder_fee' => $li['unit_cylinder_fee'],
                ]);

                $this->stock->out($li['product'], $li['quantity'], 'sale', $createdBy, "Sold via order {$order->order_code}", $order->id);
            }

            return $order->fresh(['items.product.cylinder', 'customer']);
        });

        DB::afterCommit(function () use ($order) {
            app(Notifier::class)->notifyOrderRoles(
                $order,
                ['admin', 'cashier'],
                'success',
                'New order created',
                "Order {$order->order_code} was created."
            );
        });

        return $order;
    }

    /** A repeat customer (same phone + name) reuses their row instead of creating a duplicate. */
    private function findOrCreateCustomer(array $data): Customer
    {
        $customer = Customer::firstOrCreate(
            [
                'phone' => $data['phone'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
            ],
            ['address' => $data['address'] ?? null],
        );

        if (! empty($data['address']) && $customer->address !== $data['address']) {
            $customer->update(['address' => $data['address']]);
        }

        return $customer;
    }

    /** Assign an order after any required GCash payment has been recorded. */
    public function assignDelivery(Order $order, int $deliveryStaffId): Order
    {
        $order = DB::transaction(function () use ($order, $deliveryStaffId) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== 'pending') {
                throw ValidationException::withMessages([
                    'delivery_staff_id' => 'Only pending orders can be assigned for delivery.',
                ]);
            }

            if ($order->fulfillment_type !== 'delivery') {
                throw ValidationException::withMessages([
                    'delivery_staff_id' => 'Pickup orders cannot be assigned to delivery staff.',
                ]);
            }

            if ($order->payment_method === 'gcash' && $order->payment_status !== 'paid_in_full') {
                throw ValidationException::withMessages([
                    'delivery_staff_id' => 'GCash payment must be confirmed before this order can be assigned for delivery.',
                ]);
            }

            $order->update([
                'assigned_delivery_id' => $deliveryStaffId,
                'status' => 'out_for_delivery',
                'payment_status' => $order->payment_method === 'cash' ? 'waiting_for_payment' : 'paid_in_full',
                'paid_at' => $order->payment_method === 'gcash' ? $order->paid_at : null,
            ]);

            return $order->fresh();
        });

        DB::afterCommit(function () use ($order, $deliveryStaffId) {
            $deliveryStaff = User::find($deliveryStaffId);
            if ($deliveryStaff) {
                app(Notifier::class)->send(
                    $deliveryStaff,
                    'info',
                    'New delivery assigned',
                    "Order {$order->order_code} was assigned to you.",
                    app(Notifier::class)->orderUrl($order, 'delivery')
                );
            }
        });

        return $order;
    }

    /** Mark a pending cash pickup as paid and completed. */
    public function markPickupAsPaid(Order $order): Order
    {
        $order = DB::transaction(function () use ($order) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->fulfillment_type !== 'pickup' || $order->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Only pending pick-up orders can be marked paid here.',
                ]);
            }

            if ($order->payment_method === 'gcash') {
                throw ValidationException::withMessages([
                    'payment_status' => 'GCash pick-up orders must be marked paid by recording the GCash receipt.',
                ]);
            }

            if ($order->payment_status === 'paid_in_full') {
                throw ValidationException::withMessages([
                    'payment_status' => 'This pick-up order is already paid.',
                ]);
            }

            $paidAt = now();
            $order->update([
                'payment_status' => 'paid_in_full',
                'paid_at' => $paidAt,
                'status' => 'completed',
                'delivered_at' => $paidAt,
            ]);

            return $order->fresh();
        });

        DB::afterCommit(function () use ($order) {
            app(Notifier::class)->notifyOrderRoles(
                $order,
                ['admin', 'cashier'],
                'success',
                'Payment received',
                "Payment for order {$order->order_code} was received."
            );
        });

        return $order;
    }

    /** Cancel an order and put its gas back into stock. */
    public function cancelOrder(Order $order, int $cancelledBy, ?string $reason = null): Order
    {
        $wasCompleted = $order->status === 'completed';
        $assignedDeliveryId = $order->assigned_delivery_id;
        $order = DB::transaction(function () use ($order, $cancelledBy, $reason) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status === 'cancelled') {
                throw ValidationException::withMessages(['status' => 'This order is already cancelled.']);
            }

            foreach ($order->items as $item) {
                $this->stock->in(
                    $item->product,
                    $item->quantity,
                    'order_cancelled',
                    $cancelledBy,
                    'Restocked due to order cancellation: ' . ($reason ?? 'no reason given'),
                    $order->id,
                );
            }

            $order->deliveryProof()
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'review_note' => 'Order was cancelled before delivery photo review.',
                ]);

            $order->update([
                'status' => 'cancelled',
                'payment_status' => $order->is_paid ? 'paid_in_full' : 'not_paid',
                'cancelled_reason' => $reason ?: 'No reason provided',
                'cancelled_at' => now(),
                'cancelled_by' => $cancelledBy,
            ]);

            return $order->fresh();
        });

        DB::afterCommit(function () use ($order, $cancelledBy, $reason, $wasCompleted, $assignedDeliveryId) {
            $actorName = User::find($cancelledBy)?->name ?? 'A user';
            $title = $wasCompleted ? 'Sales transaction voided' : 'Order cancelled';
            $message = "{$actorName} {$title} order {$order->order_code}. Reason: " . ($reason ?: 'No reason provided');
            $notifier = app(Notifier::class);
            $notifier->notifyOrderRoles($order, ['admin', 'cashier'], 'warning', $title, $message);
            if ($assignedDeliveryId) {
                $deliveryStaff = User::find($assignedDeliveryId);
                if ($deliveryStaff) {
                    $notifier->send($deliveryStaff, 'warning', $title, $message, $notifier->orderUrl($order, 'delivery'));
                }
            }
        });

        return $order;
    }
}
