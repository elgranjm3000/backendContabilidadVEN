<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Invoice;

class InvoicePolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canView($user);
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $this->belongsToUserCompany($user, $invoice) && $this->canView($user);
    }

    public function create(User $user): bool
    {
        return $this->canCreate($user);
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $this->belongsToUserCompany($user, $invoice) && $this->canUpdate($user);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $this->belongsToUserCompany($user, $invoice) && $this->canDelete($user);
    }
}