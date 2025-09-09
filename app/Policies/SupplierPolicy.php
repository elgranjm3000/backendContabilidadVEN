<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Supplier;

class SupplierPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Supplier $supplier): bool
    {
        return $this->belongsToUserCompany($user, $supplier) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, Supplier $supplier): bool
    {
        return $this->belongsToUserCompany($user, $supplier) && $this->canUpdate($user);
    }

    public function delete(User $user, Supplier $supplier): bool
    {
        return $this->belongsToUserCompany($user, $supplier) && $this->canDelete($user);
    }
}