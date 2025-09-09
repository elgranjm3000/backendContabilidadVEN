<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Transaction;

class TransactionPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Transaction $transaction): bool
    {
        return $this->belongsToUserCompany($user, $transaction) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $this->belongsToUserCompany($user, $transaction) && $this->canUpdate($user);
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $this->belongsToUserCompany($user, $transaction) && $this->canDelete($user);
    }
}