<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Company;

class CompanyPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function view(User $user, Company $company): bool
    {
        return $user->role === 'admin' || $user->canAccessCompany($company->id);
    }

    public function create(User $user): bool
    {
        return $user->role === 'admin';
    }

    public function update(User $user, Company $company): bool
    {
        return $user->role === 'admin' || 
               ($this->belongsToUserCompany($user, $company) && $this->canManage($user));
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->role === 'admin';
    }
}