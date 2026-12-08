<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Order;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        return $user->id === $order->user_id
            || $user->roles()->where('name', 'admin')->exists();
    }

    public function create(User $user): bool
    {
        return $user->roles()->where('name', 'customer')->exists()
            || $user->roles()->where('name', 'admin')->exists();
    }

    public function update(User $user, Order $order): bool
    {
        return $user->roles()->where('name', 'admin')->exists();
    }

    public function delete(User $user, Order $order): bool
    {
        return $user->id === $order->user_id
            || $user->roles()->where('name', 'admin')->exists();
    }

    public function manageItems(User $user, Order $order): bool
    {
        return $user->id === $order->user_id
            || $user->roles()->where('name', 'admin')->exists();
    }
}
