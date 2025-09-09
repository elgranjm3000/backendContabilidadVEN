<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompanyController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ClientController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TaxRateController;
use App\Http\Controllers\Api\TaxRetentionController;
use App\Http\Controllers\Api\BankAccountController;
use App\Http\Controllers\Api\PaymentMethodController;

Route::prefix('v1')->group(function () {
    
    // Public routes
    Route::post('/auth/login', [AuthController::class, 'login']);
    
    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
       // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Companies
    Route::apiResource('companies', CompanyController::class);
    Route::get('companies/{company}/stats', [CompanyController::class, 'stats']);

    // Users
    Route::apiResource('users', UserController::class);

    // Customers
    Route::apiResource('customers', CustomerController::class);
    Route::get('customers/{customer}/invoices', [CustomerController::class, 'invoices']);
    Route::get('customers/{customer}/stats', [CustomerController::class, 'stats']);

    // Suppliers
    Route::apiResource('suppliers', SupplierController::class);
    Route::get('suppliers/{supplier}/invoices', [SupplierController::class, 'invoices']);
    Route::get('suppliers/{supplier}/stats', [SupplierController::class, 'stats']);

    // Products
    Route::apiResource('products', ProductController::class);
    Route::post('products/{product}/update-stock', [ProductController::class, 'updateStock']);
    Route::get('products/low-stock', [ProductController::class, 'lowStock']);
    Route::get('products/categories', [ProductController::class, 'categories']);

    // Invoices
    Route::apiResource('invoices', InvoiceController::class);
    Route::post('invoices/{invoice}/mark-as-paid', [InvoiceController::class, 'markAsPaid']);
    Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel']);
    Route::post('invoices/{invoice}/duplicate', [InvoiceController::class, 'duplicate']);

    // Payments
    Route::apiResource('payments', PaymentController::class);

    // Accounts
    Route::apiResource('accounts', AccountController::class);
    Route::get('accounts/{account}/balance', [AccountController::class, 'balance']);
    Route::get('accounts/{account}/transactions', [AccountController::class, 'transactions']);

    // Transactions
    Route::apiResource('transactions', TransactionController::class);
    Route::post('transactions/{transaction}/reconcile', [TransactionController::class, 'reconcile']);

    // Tax Rates
    Route::apiResource('tax-rates', TaxRateController::class);

    // Tax Retentions
    Route::apiResource('tax-retentions', TaxRetentionController::class);

    // Bank Accounts
    Route::apiResource('bank-accounts', BankAccountController::class);
    Route::get('bank-accounts/{bankAccount}/transactions', [BankAccountController::class, 'transactions']);

    // Payment Methods
    Route::apiResource('payment-methods', PaymentMethodController::class);

    // Reports
    Route::prefix('reports')->group(function () {
        Route::get('balance-sheet', [ReportController::class, 'balanceSheet']);
        Route::get('income-statement', [ReportController::class, 'incomeStatement']);
        Route::get('trial-balance', [ReportController::class, 'trialBalance']);
        Route::get('cash-flow', [ReportController::class, 'cashFlow']);
        Route::get('accounts-receivable', [ReportController::class, 'accountsReceivable']);
        Route::get('accounts-payable', [ReportController::class, 'accountsPayable']);
        Route::get('sales-summary', [ReportController::class, 'salesSummary']);
        Route::get('purchases-summary', [ReportController::class, 'purchasesSummary']);
        Route::get('tax-summary', [ReportController::class, 'taxSummary']);
    });

    // Dashboard
    Route::get('dashboard/stats', [ReportController::class, 'dashboardStats']);  
      
    });
});
