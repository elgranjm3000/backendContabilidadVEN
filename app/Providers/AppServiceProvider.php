<?php

namespace App\Providers;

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

use App\Policies\UserPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\SupplierPolicy;
use App\Policies\ProductPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\PaymentPolicy;
use App\Policies\AccountPolicy;
use App\Policies\TransactionPolicy;
use App\Policies\TaxRatePolicy;
use App\Policies\TaxRetentionPolicy;
use App\Policies\BankAccountPolicy;
use App\Policies\PaymentMethodPolicy;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        User::class => UserPolicy::class,
        Company::class => CompanyPolicy::class,
        Customer::class => CustomerPolicy::class,
        Supplier::class => SupplierPolicy::class,
        Product::class => ProductPolicy::class,
        Invoice::class => InvoicePolicy::class,
        Payment::class => PaymentPolicy::class,
        Account::class => AccountPolicy::class,
        Transaction::class => TransactionPolicy::class,
        TaxRate::class => TaxRatePolicy::class,
        TaxRetention::class => TaxRetentionPolicy::class,
        BankAccount::class => BankAccountPolicy::class,
        PaymentMethod::class => PaymentMethodPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        // Additional authorization logic can be added here
    }
}