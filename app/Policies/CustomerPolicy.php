<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Customer;

class CustomerPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->belongsToUserCompany($user, $customer) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, Customer $customer): bool
    {
        return $this->belongsToUserCompany($user, $customer) && $this->canUpdate($user);
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $this->belongsToUserCompany($user, $customer) && $this->canDelete($user);
    }
}