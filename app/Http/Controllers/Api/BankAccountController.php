<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreBankAccountRequest;
use App\Http\Requests\UpdateBankAccountRequest;
use App\Models\BankAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BankAccountController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(BankAccount::class, 'bankAccount');
    }

    public function index(Request $request): JsonResponse
    {
        $bankAccounts = BankAccount::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['account:id,name,code'])
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('bank_name', 'like', "%{$request->search}%")
                          ->orWhere('account_number', 'like', "%{$request->search}%");
                });
            })
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->currency, fn($q) => $q->where('currency', $request->currency))
            ->when($request->account_type, fn($q) => $q->where('account_type', $request->account_type))
            ->orderBy('bank_name')
            ->paginate($request->per_page ?? 15);

        // Add current balance to each bank account
        $bankAccounts->getCollection()->transform(function ($bankAccount) {
            $bankAccount->current_balance = $bankAccount->current_balance;
            $bankAccount->formatted_account_number = $bankAccount->formatted_account_number;
            return $bankAccount;
        });

        return $this->paginatedResponse($bankAccounts);
    }

    public function store(StoreBankAccountRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;

        $bankAccount = BankAccount::create($data);
        $bankAccount->load(['account:id,name,code']);
        $bankAccount->current_balance = $bankAccount->current_balance;

        return $this->successResponse($bankAccount, 'Bank account created successfully', 201);
    }

    public function show(BankAccount $bankAccount): JsonResponse
    {
        $bankAccount->load([
            'account:id,name,code',
            'bankTransactions' => function($query) {
                $query->latest('transaction_date')->limit(10);
            }
        ]);

        $bankAccount->current_balance = $bankAccount->current_balance;
        $bankAccount->formatted_account_number = $bankAccount->formatted_account_number;

        return $this->successResponse($bankAccount);
    }

    public function update(UpdateBankAccountRequest $request, BankAccount $bankAccount): JsonResponse
    {
        $bankAccount->update($request->validated());
        $bankAccount->load(['account:id,name,code']);
        $bankAccount->current_balance = $bankAccount->current_balance;

        return $this->successResponse($bankAccount, 'Bank account updated successfully');
    }

    public function destroy(BankAccount $bankAccount): JsonResponse
    {
        // Check if bank account has transactions
        if ($bankAccount->bankTransactions()->exists()) {
            return $this->errorResponse('Cannot delete bank account with transactions', 422);
        }

        $bankAccount->delete();

        return $this->successResponse(null, 'Bank account deleted successfully');
    }

    public function transactions(BankAccount $bankAccount, Request $request): JsonResponse
    {
        $transactions = $bankAccount->bankTransactions()
            ->with(['transaction' => function($q) {
                $q->with('createdBy:id,name');
            }])
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->from_date, fn($q) => $q->where('transaction_date', '>=', $request->from_date))
            ->when($request->to_date, fn($q) => $q->where('transaction_date', '<=', $request->to_date))
            ->when($request->is_reconciled !== null, fn($q) => $q->where('is_reconciled', $request->boolean('is_reconciled')))
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('reference', 'like', "%{$request->search}%")
                          ->orWhere('description', 'like', "%{$request->search}%");
                });
            })
            ->latest('transaction_date')
            ->paginate($request->per_page ?? 25);

        return $this->paginatedResponse($transactions);
    }

    public function reconcile(BankAccount $bankAccount, Request $request): JsonResponse
    {
        $request->validate([
            'transaction_ids' => ['required', 'array'],
            'transaction_ids.*' => ['integer', 'exists:bank_transactions,id'],
            'statement_balance' => ['required', 'numeric']
        ]);

        $transactions = $bankAccount->bankTransactions()
            ->whereIn('id', $request->transaction_ids)
            ->where('is_reconciled', false)
            ->get();

        if ($transactions->count() !== count($request->transaction_ids)) {
            return $this->errorResponse('Some transactions are not found or already reconciled', 422);
        }

        // Calculate the reconciled balance
        $reconciledBalance = $bankAccount->opening_balance;
        $reconciledBalance += $bankAccount->bankTransactions()
            ->where('is_reconciled', true)
            ->where('type', 'credit')
            ->sum('amount');
        $reconciledBalance -= $bankAccount->bankTransactions()
            ->where('is_reconciled', true)
            ->where('type', 'debit')
            ->sum('amount');

        // Add new reconciled transactions
        foreach ($transactions as $transaction) {
            if ($transaction->type === 'credit') {
                $reconciledBalance += $transaction->amount;
            } else {
                $reconciledBalance -= $transaction->amount;
            }
        }

        // Check if reconciled balance matches statement balance
        if (abs($reconciledBalance - $request->statement_balance) > 0.01) {
            return $this->errorResponse('Reconciled balance does not match statement balance', 422);
        }

        // Mark transactions as reconciled
        $bankAccount->bankTransactions()
            ->whereIn('id', $request->transaction_ids)
            ->update(['is_reconciled' => true]);

        return $this->successResponse([
            'reconciled_transactions' => $transactions->count(),
            'reconciled_balance' => $reconciledBalance,
            'statement_balance' => $request->statement_balance
        ], 'Transactions reconciled successfully');
    }

    public function balance(BankAccount $bankAccount, Request $request): JsonResponse
    {
        $asOfDate = $request->date ?? now()->format('Y-m-d');

        $transactions = $bankAccount->bankTransactions()
            ->where('transaction_date', '<=', $asOfDate)
            ->get();

        $totalCredits = $transactions->where('type', 'credit')->sum('amount');
        $totalDebits = $transactions->where('type', 'debit')->sum('amount');
        $balance = $bankAccount->opening_balance + $totalCredits - $totalDebits;

        $reconciledCredits = $transactions->where('type', 'credit')
            ->where('is_reconciled', true)->sum('amount');
        $reconciledDebits = $transactions->where('type', 'debit')
            ->where('is_reconciled', true)->sum('amount');
        $reconciledBalance = $bankAccount->opening_balance + $reconciledCredits - $reconciledDebits;

        return $this->successResponse([
            'bank_account' => $bankAccount,
            'as_of_date' => $asOfDate,
            'opening_balance' => $bankAccount->opening_balance,
            'total_credits' => $totalCredits,
            'total_debits' => $totalDebits,
            'current_balance' => $balance,
            'reconciled_balance' => $reconciledBalance,
            'unreconciled_difference' => $balance - $reconciledBalance,
            'transaction_count' => $transactions->count()
        ]);
    }
}