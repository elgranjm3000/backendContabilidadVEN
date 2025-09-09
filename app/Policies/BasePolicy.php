<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Account;
use App\Models\Transaction;
use App\Models\TaxRate;
use App\Models\TaxRetention;
use App\Models\BankAccount;
use App\Models\PaymentMethod;

// BasePolicy - Common authorization logic
abstract class BasePolicy
{
    protected function belongsToUserCompany(User $user, $model): bool
    {
        return $model->company_id === $user->company_id;
    }

    protected function canManage(User $user): bool
    {
        return in_array($user->role, ['admin', 'accountant']);
    }

    protected function canView(User $user): bool
    {
        return in_array($user->role, ['admin', 'accountant', 'analyst', 'guest']);
    }

    protected function canCreate(User $user): bool
    {
        return in_array($user->role, ['admin', 'accountant']);
    }

    protected function canUpdate(User $user): bool
    {
        return in_array($user->role, ['admin', 'accountant']);
    }

    protected function canDelete(User $user): bool
    {
        return in_array($user->role, ['admin', 'accountant']);
    }
}

