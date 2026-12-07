<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isStaff() && $actor->isActive();
    }

    public function view(User $actor, Payment $payment): bool
    {
        return $actor->isStaff() && $actor->isActive();
    }

    public function create(User $actor): bool
    {
        return $actor->isStaff() && $actor->isActive();
    }
}
