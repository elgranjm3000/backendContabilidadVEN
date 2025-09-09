<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function view(User $user, User $model): bool
    {
        return $this->canManage($user) && $user->company_id === $model->company_id;
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->canManage($user) && $user->company_id === $model->company_id;
    }

    public function delete(User $user, User $model): bool
    {
        return $this->canManage($user) && 
               $user->company_id === $model->company_id && 
               $user->id !== $model->id; // Can't delete self
    }
}