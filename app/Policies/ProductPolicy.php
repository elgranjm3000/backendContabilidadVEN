<?php
namespace App\Policies;

use App\Models\User;
use App\Models\Product;

class ProductPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Product $product): bool
    {
        return $this->belongsToUserCompany($user, $product) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->belongsToUserCompany($user, $product) && $this->canUpdate($user);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->belongsToUserCompany($user, $product) && $this->canDelete($user);
    }
}
