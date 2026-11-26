<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

abstract class Controller
{
    protected function ensureStaff(User $user): void
    {
        if (! $user->isStaff()) {
            throw new AccessDeniedHttpException('Недостаточно прав.');
        }
    }

    protected function ensureAdmin(User $user): void
    {
        if (! $user->isAdmin()) {
            throw new AccessDeniedHttpException('Только администратор может выполнять это действие.');
        }
    }

    protected function ensureCanViewOrder(User $user, Order $order): void
    {
        if (! $user->isStaff() && $order->user_id !== $user->id) {
            throw new AccessDeniedHttpException('Заказ не принадлежит текущему пользователю.');
        }
    }
}
