<?php
namespace App\Policies;

use App\Models\User;
use App\Models\TaxRetention;

class TaxRetentionPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, TaxRetention $taxRetention): bool
    {
        return $this->belongsToUserCompany($user, $taxRetention) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, TaxRetention $taxRetention): bool
    {
        return $this->belongsToUserCompany($user, $taxRetention) && $this->canUpdate($user);
    }

    public function delete(User $user, TaxRetention $taxRetention): bool
    {
        return $this->belongsToUserCompany($user, $taxRetention) && $this->canDelete($user);
    }
}
