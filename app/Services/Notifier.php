<?php

namespace App\Services;

use App\Models\Order;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Throwable;

class Notifier
{
    public function send(User $user, string $type, string $title, string $message, ?string $url = null): void
    {
        try {
            if (Auth::id() === $user->id) {
                return;
            }
            $user->notify(new AppNotification($type, $title, $message, $url));
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function roles(array $roles, string $type, string $title, string $message, ?string $url = null): void
    {
        try {
            foreach (User::whereIn('role', $roles)->where('is_active', true)->get() as $user) {
                $this->send($user, $type, $title, $message, $url);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    public function orderUrl(Order $order, string $role): ?string
    {
        try {
            $route = match ($role) {
                'admin' => 'admin.orders.show',
                'cashier' => 'cashier.orders.show',
                'delivery' => 'delivery.orders.show',
                default => null,
            };
            return $route ? Route::has($route) ? route($route, $order, false) : null : null;
        } catch (Throwable $exception) {
            report($exception);
            return null;
        }
    }

    public function notifyOrderRoles(Order $order, array $roles, string $type, string $title, string $message): void
    {
        foreach ($roles as $role) {
            $url = $this->orderUrl($order, $role);
            $this->roles([$role], $type, $title, $message, $url);
        }
    }

    public function notifyInventory(string $title, string $message, string $type = 'warning'): void
    {
        foreach (User::whereIn('role', ['admin', 'cashier'])->where('is_active', true)->get() as $user) {
            $url = $user->role === 'admin' ? '/admin/inventory' : '/cashier/inventory';
            $this->send($user, $type, $title, $message, $url);
        }
    }
}
