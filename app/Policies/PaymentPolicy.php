<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Payment;

class PaymentPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->belongsToUserCompany($user, $payment) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, Payment $payment): bool
    {
        return $this->belongsToUserCompany($user, $payment) && $this->canUpdate($user);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $this->belongsToUserCompany($user, $payment) && $this->canDelete($user);
    }
}