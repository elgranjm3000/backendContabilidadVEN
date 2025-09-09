<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreAccountRequest;
use App\Http\Requests\UpdateAccountRequest;
use App\Models\Account;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Account::class, 'account');
    }

    public function index(Request $request): JsonResponse
    {
        $accounts = Account::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['parent:id,name,code'])
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('name', 'like', "%{$request->search}%")
                          ->orWhere('code', 'like', "%{$request->search}%");
                });
            })
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->parent_only, fn($q) => $q->whereNull('parent_id'))
            ->orderBy('code')
            ->paginate($request->per_page ?? 50);

        return $this->paginatedResponse($accounts);
    }

    public function store(StoreAccountRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;

        $account = Account::create($data);
        $account->load(['parent:id,name,code']);

        return $this->successResponse($account, 'Account created successfully', 201);
    }

    public function show(Account $account): JsonResponse
    {
        $account->load([
            'parent:id,name,code',
            'children:id,name,code,type,is_active'
        ]);

        $account->full_code = $account->full_code;
        $account->is_parent = $account->isParent();

        return $this->successResponse($account);
    }

    public function update(UpdateAccountRequest $request, Account $account): JsonResponse
    {
        $account->update($request->validated());
        $account->load(['parent:id,name,code']);

        return $this->successResponse($account, 'Account updated successfully');
    }

    public function destroy(Account $account): JsonResponse
    {
        // Check if account has children
        if ($account->children()->exists()) {
            return $this->errorResponse('Cannot delete account with sub-accounts', 422);
        }

        // Check if account has transactions
        if ($account->transactionDetails()->exists()) {
            return $this->errorResponse('Cannot delete account with transactions', 422);
        }

        // Check if account is used by products
        if ($account->productsIncome()->exists() || $account->productsExpense()->exists()) {
            return $this->errorResponse('Cannot delete account used by products', 422);
        }

        $account->delete();

        return $this->successResponse(null, 'Account deleted successfully');
    }

    public function balance(Account $account, Request $request): JsonResponse
    {
        $startDate = $request->start_date ? $request->start_date : now()->startOfYear();
        $endDate = $request->end_date ? $request->end_date : now();

        $transactions = $account->transactionDetails()
            ->whereHas('transaction', function($q) use ($startDate, $endDate) {
                $q->whereBetween('transaction_date', [$startDate, $endDate]);
            })
            ->get();

        $totalDebits = $transactions->sum('debit');
        $totalCredits = $transactions->sum('credit');

        // Calculate balance based on account type
        $balance = match($account->type) {
            'asset', 'expense' => $totalDebits - $totalCredits,
            'liability', 'equity', 'income' => $totalCredits - $totalDebits,
            default => $totalDebits - $totalCredits
        };

        $balanceData = [
            'account' => $account,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'totals' => [
                'debits' => $totalDebits,
                'credits' => $totalCredits,
                'balance' => $balance
            ],
            'transaction_count' => $transactions->count()
        ];

        return $this->successResponse($balanceData);
    }

    public function transactions(Account $account, Request $request): JsonResponse
    {
        $transactions = $account->transactionDetails()
            ->with(['transaction' => function($q) {
                $q->with('createdBy:id,name')
                  ->orderBy('transaction_date', 'desc');
            }])
            ->when($request->start_date, function($q) use ($request) {
                $q->whereHas('transaction', fn($query) => 
                    $query->where('transaction_date', '>=', $request->start_date)
                );
            })
            ->when($request->end_date, function($q) use ($request) {
                $q->whereHas('transaction', fn($query) => 
                    $query->where('transaction_date', '<=', $request->end_date)
                );
            })
            ->paginate($request->per_page ?? 25);

        return $this->paginatedResponse($transactions);
    }

    public function tree(Request $request): JsonResponse
    {
        $accounts = Account::where('company_id', auth()->user()->company_id)
            ->with(['children' => function($q) {
                $q->where('is_active', true)->orderBy('code');
            }])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return $this->successResponse($accounts);
    }