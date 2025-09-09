<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Account;

class AccountPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Account $account): bool
    {
        return $this->belongsToUserCompany($user, $account) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, Account $account): bool
    {
        return $this->belongsToUserCompany($user, $account) && $this->canUpdate($user);
    }

    public function delete(User $user, Account $account): bool
    {
        return $this->belongsToUserCompany($user, $account) && $this->canDelete($user);
    }
}