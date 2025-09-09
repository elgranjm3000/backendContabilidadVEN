<?php

namespace App\Policies;

use App\Models\User;
use App\Models\PaymentMethod;

class PaymentMethodPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, PaymentMethod $paymentMethod): bool
    {
        return $this->belongsToUserCompany($user, $paymentMethod) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, PaymentMethod $paymentMethod): bool
    {
        return $this->belongsToUserCompany($user, $paymentMethod) && $this->canUpdate($user);
    }

    public function delete(User $user, PaymentMethod $paymentMethod): bool
    {
        return $this->belongsToUserCompany($user, $paymentMethod) && $this->canDelete($user);
    }
}