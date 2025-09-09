<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TaxRate;

class TaxRatePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, TaxRate $taxRate): bool
    {
        return $this->belongsToUserCompany($user, $taxRate) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, TaxRate $taxRate): bool
    {
        return $this->belongsToUserCompany($user, $taxRate) && $this->canUpdate($user);
    }

    public function delete(User $user, TaxRate $taxRate): bool
    {
        return $this->belongsToUserCompany($user, $taxRate) && $this->canDelete($user);
    }
}
