<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Cylinder;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class SalesExpenseSeeder extends Seeder
{
    public function run(): void
    {
        Order::where('order_code', 'like', 'SEED-%')->delete();
        Customer::where('first_name', 'Seed')->delete();

        $owner = User::where('role', 'admin')->first();
        if (! $owner) {
            $owner = User::first();
        }

        if (! $owner) {
            $owner = User::create([
                'first_name' => 'Seed',
                'last_name' => 'Admin',
                'email' => 'seed-admin@silvalpg.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_active' => true,
            ]);
        }

        $products = Product::with('cylinder')->where('is_active', true)->get();
        if ($products->isEmpty()) {
            $cylinder = Cylinder::firstOrCreate(
                ['name' => '11kg'],
                ['price' => 1500.00, 'is_active' => true],
            );

            $product = Product::firstOrCreate(
                ['name' => 'Seed LPG'],
                [
                    'cylinder_id' => $cylinder->id,
                    'gas_price' => 1000.00,
                    'current_stock' => 50,
                    'max_capacity' => 100,
                    'reorder_level' => 20,
                    'is_active' => true,
                ],
            );
            $products = collect([$product->load('cylinder')]);
        }

        $customerNames = [
            ['Maria', 'Santos'],
            ['Juan', 'Reyes'],
            ['Ana', 'Garcia'],
            ['Jose', 'Mendoza'],
            ['Rosa', 'Flores'],
            ['Carlos', 'Dela Cruz'],
            ['Liza', 'Torres'],
            ['Mark', 'Villanueva'],
            ['Nina', 'Ramos'],
            ['Paul', 'Bautista'],
        ];
        $customerAddresses = [
            '123 Rizal Street, Davao City',
            '45 Bonifacio Avenue, Davao City',
            '78 Mabini Road, Davao City',
            '16 Roxas Street, Davao City',
            '209 San Pedro Avenue, Davao City',
            '34 Quezon Boulevard, Davao City',
            '67 MacArthur Highway, Davao City',
            '92 Sta. Ana Street, Davao City',
            '18 Claveria Road, Davao City',
            '55 T. Chavez Street, Davao City',
        ];

        for ($i = 1; $i <= 50; $i++) {
            $customerIndex = ($i - 1) % count($customerNames);
            [$firstName, $lastName] = $customerNames[$customerIndex];
            $customer = Customer::updateOrCreate(
                [
                    'phone' => '0917' . str_pad((string) (600000 + (($i - 1) % 10)), 7, '0', STR_PAD_LEFT),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                ],
                [
                    'address' => $customerAddresses[$customerIndex],
                ],
            );

            $product = $products[($i - 1) % $products->count()];
            $quantity = ($i % 3) + 1;
            $hasOwnCylinder = $i % 4 !== 0;
            $cylinderFee = $hasOwnCylinder ? 0 : (float) ($product->cylinder->price ?? 0);
            $subtotal = (float) $product->gas_price * $quantity;
            $feeTotal = $cylinderFee * $quantity;
            $date = now()->subDays($i % 30)->startOfDay()->addHours(8 + ($i % 8));
            $paid = $i % 5 !== 0;
            $fulfillment = $i % 3 === 0 ? 'pickup' : 'delivery';

            $order = Order::updateOrCreate(
                ['order_code' => 'ORD-' . str_pad((string) $i, 3, '0', STR_PAD_LEFT)],
                [
                    'customer_id' => $customer->id,
                    'order_date' => $date->toDateString(),
                    'fulfillment_type' => $fulfillment,
                    'scheduled_delivery_date' => $fulfillment === 'delivery' ? $date->toDateString() : null,
                    'delivery_address' => $fulfillment === 'delivery' ? $customer->address : null,
                    'subtotal' => $subtotal,
                    'cylinder_fee_total' => $feeTotal,
                    'payment_method' => $i % 2 === 0 ? 'cash' : 'gcash',
                    'payment_status' => $paid ? 'paid_in_full' : 'waiting_for_payment',
                    'paid_at' => $paid ? $date : null,
                    'status' => 'completed',
                    'delivered_at' => $date,
                    'created_by' => $owner->id,
                    'notes' => 'Seeded sales record',
                ],
            );

            $order->items()->delete();
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'has_own_cylinder' => $hasOwnCylinder,
                'unit_gas_price' => $product->gas_price,
                'unit_cylinder_fee' => $cylinderFee,
            ]);
        }

        $categoryNames = ['Fuel', 'Supplier Restock', 'Salaries', 'Utilities'];
        Expense::where('note', 'like', 'Seeded expense %')->delete();
        Expense::where('note', 'like', 'Seeded — %')->delete();
        Expense::whereIn('note', [
            'Fuel for delivery motorcycle',
            'Diesel for delivery vehicle',
            'Motorcycle oil and lubricant',
            'Vehicle tire replacement',
            'Delivery rider meal allowance',
            'Monthly LPG supplier restock',
            'Replacement regulator inventory',
            'Cylinder safety valve restock',
            'Warehouse LPG product purchase',
            'Emergency cylinder restock',
            'Cashier monthly salary',
            'Delivery rider monthly salary',
            'Assistant salary payroll',
            'Overtime pay for delivery staff',
            'Employee benefit allowance',
            'Electric bill',
            'Water bill',
            'Internet service subscription',
            'Phone load for business line',
            'Shop lighting maintenance',
            'LPG warehouse rent',
            'Store signboard repair',
            'Fire extinguisher refill',
            'Safety gloves and boots',
            'Gas leak detector purchase',
            'Warehouse cleaning supplies',
            'Office printing and paper',
            'Customer receipt printing',
            'Packaging tape and labels',
            'Store pest control',
            'Fire safety inspection fee',
            'Municipal business permit',
            'Annual accounting fee',
            'Bookkeeping service',
            'Waste disposal fee',
            'Cylinder washing supplies',
            'Cylinder transport fee',
            'LPG delivery loading fee',
            'Forklift fuel expense',
            'Storage rack repair',
            'Warehouse door lock replacement',
            'Emergency electrical repair',
            'Air ventilation maintenance',
            'Office chair replacement',
            'Work gloves restock',
            'Mobile data allowance',
            'Customer refund for damaged cylinder',
            'Price discrepancy adjustment',
            'Promotion and flyer printing',
            'General store maintenance',
        ])->delete();

        $expenseDescriptions = [
            'Fuel' => [
                'Fuel for delivery motorcycle',
                'Diesel for delivery vehicle',
                'Motorcycle oil and lubricant',
                'Vehicle tire replacement',
                'Delivery rider fuel allowance',
                'Forklift fuel expense',
                'Cylinder transport fuel cost',
                'Monthly motorcycle maintenance',
                'Delivery vehicle oil change',
                'Road toll for LPG delivery',
                'Vehicle registration expense',
                'Delivery vehicle tire repair',
                'Emergency vehicle fuel',
            ],
            'Supplier Restock' => [
                'Monthly LPG supplier restock',
                'Replacement regulator inventory',
                'Cylinder safety valve restock',
                'Warehouse LPG product purchase',
                'Emergency cylinder restock',
                'Cylinder seal and valve restock',
                'New cylinder inventory purchase',
                'Bulk LPG refill stock purchase',
                'Supplier restock delivery charge',
                'Cylinder washer restock',
                'Warehouse stock restocking',
                'Safety valve inventory purchase',
                'Replacement cylinder purchase',
            ],
            'Salaries' => [
                'Cashier monthly salary',
                'Delivery rider monthly salary',
                'Assistant salary payroll',
                'Overtime pay for delivery staff',
                'Employee benefit allowance',
                'Warehouse staff monthly salary',
                'Store assistant overtime',
                'Delivery supervisor payroll',
                'Employee holiday pay',
                'Staff meal allowance',
                'Payroll tax and deductions',
                'Performance bonus',
                'Temporary worker wages',
            ],
            'Utilities' => [
                'Electric bill',
                'Water bill',
                'Internet service subscription',
                'Phone load for business line',
                'Shop lighting maintenance',
                'Warehouse cleaning supplies',
                'Office printing and paper',
                'Store pest control',
                'Waste disposal fee',
                'Warehouse door lock replacement',
                'Emergency electrical repair',
                'Air ventilation maintenance',
                'General store maintenance',
            ],
        ];
        $categoryDescriptionIndex = array_fill_keys($categoryNames, 0);

        for ($i = 1; $i <= 50; $i++) {
            $category = ExpenseCategory::firstOrCreate(
                ['name' => $categoryNames[($i - 1) % count($categoryNames)]],
            );
            $categoryName = $category->name;
            $descriptionIndex = $categoryDescriptionIndex[$categoryName] % count($expenseDescriptions[$categoryName]);
            $categoryDescriptionIndex[$categoryName]++;
            $description = $expenseDescriptions[$categoryName][$descriptionIndex];

            $date = now()->subDays(($i - 1) % 30)->startOfDay()->addHours(9 + ($i % 7));
            $amount = match ($category->name) {
                'Fuel' => 350 + ($i % 5) * 100,
                'Supplier Restock' => 2500 + ($i % 8) * 500,
                'Salaries' => 3000 + ($i % 4) * 250,
                default => 700 + ($i % 6) * 150,
            };

            Expense::updateOrCreate(
                ['note' => $description],
                [
                    'expense_category_id' => $category->id,
                    'amount' => $amount,
                    'expense_date' => $date->toDateString(),
                    'created_by' => $owner->id,
                ],
            );
        }
    }
}