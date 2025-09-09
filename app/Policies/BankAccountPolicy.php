<?php

namespace App\Policies;

use App\Models\User;
use App\Models\BankAccount;

class BankAccountPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, BankAccount $bankAccount): bool
    {
        return $this->belongsToUserCompany($user, $bankAccount) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, BankAccount $bankAccount): bool
    {
        return $this->belongsToUserCompany($user, $bankAccount) && $this->canUpdate($user);
    }

    public function delete(User $user, BankAccount $bankAccount): bool
    {
        return $this->belongsToUserCompany($user, $bankAccount) && $this->canDelete($user);
    }
}