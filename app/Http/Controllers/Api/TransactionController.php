<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreTransactionRequest;
use App\Http\Requests\UpdateTransactionRequest;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransactionController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Transaction::class, 'transaction');
    }

    public function index(Request $request): JsonResponse
    {
        $transactions = Transaction::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['createdBy:id,name', 'details.account:id,name,code'])
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->is_reconciled !== null, fn($q) => $q->where('is_reconciled', $request->boolean('is_reconciled')))
            ->when($request->from_date, fn($q) => $q->where('transaction_date', '>=', $request->from_date))
            ->when($request->to_date, fn($q) => $q->where('transaction_date', '<=', $request->to_date))
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('reference_number', 'like', "%{$request->search}%")
                          ->orWhere('description', 'like', "%{$request->search}%");
                });
            })
            ->latest('transaction_date')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($transactions);
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;
        $data['created_by'] = auth()->id();
        $data['reference_number'] = $this->generateReferenceNumber();

        DB::beginTransaction();
        try {
            $transaction = Transaction::create($data);

            // Create transaction details
            if (isset($data['details'])) {
                $totalDebits = 0;
                $totalCredits = 0;

                foreach ($data['details'] as $detail) {
                    $detail['transaction_id'] = $transaction->id;
                    $transaction->details()->create($detail);
                    
                    $totalDebits += $detail['debit'] ?? 0;
                    $totalCredits += $detail['credit'] ?? 0;
                }

                // Validate that debits equal credits
                if (abs($totalDebits - $totalCredits) > 0.01) {
                    throw new \Exception('Transaction is not balanced. Debits must equal credits.');
                }

                $transaction->update(['total_amount' => $totalDebits]);
            }

            $transaction->load(['details.account', 'createdBy']);
            
            DB::commit();
            return $this->successResponse($transaction, 'Transaction created successfully', 201);
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error creating transaction: ' . $e->getMessage(), 500);
        }
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $transaction->load([
            'details.account:id,name,code,type',
            'createdBy:id,name',
            'bankTransactions',
            'taxRetentions'
        ]);

        $transaction->total_debits = $transaction->total_debits;
        $transaction->total_credits = $transaction->total_credits;
        $transaction->is_balanced = $transaction->isBalanced();

        return $this->successResponse($transaction);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): JsonResponse
    {
        if ($transaction->is_reconciled) {
            return $this->errorResponse('Cannot update reconciled transaction', 422);
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            $transaction->update($data);

            // Update details if provided
            if (isset($data['details'])) {
                // Delete existing details
                $transaction->details()->delete();

                $totalDebits = 0;
                $totalCredits = 0;

                // Create new details
                foreach ($data['details'] as $detail) {
                    $detail['transaction_id'] = $transaction->id;
                    $transaction->details()->create($detail);
                    
                    $totalDebits += $detail['debit'] ?? 0;
                    $totalCredits += $detail['credit'] ?? 0;
                }

                // Validate that debits equal credits
                if (abs($totalDebits - $totalCredits) > 0.01) {
                    throw new \Exception('Transaction is not balanced. Debits must equal credits.');
                }

                $transaction->update(['total_amount' => $totalDebits]);
            }

            $transaction->load(['details.account', 'createdBy']);
            
            DB::commit();
            return $this->successResponse($transaction, 'Transaction updated successfully');
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error updating transaction: ' . $e->getMessage(), 500);
        }
    }

    public function destroy(Transaction $transaction): JsonResponse
    {
        if ($transaction->is_reconciled) {
            return $this->errorResponse('Cannot delete reconciled transaction', 422);
        }

        $transaction->delete();

        return $this->successResponse(null, 'Transaction deleted successfully');
    }

    public function reconcile(Transaction $transaction): JsonResponse
    {
        if ($transaction->is_reconciled) {
            return $this->errorResponse('Transaction is already reconciled', 422);
        }

        if (!$transaction->isBalanced()) {
            return $this->errorResponse('Cannot reconcile unbalanced transaction', 422);
        }

        $transaction->update(['is_reconciled' => true]);

        return $this->successResponse($transaction, 'Transaction reconciled successfully');
    }

    public function unreconcile(Transaction $transaction): JsonResponse
    {
        if (!$transaction->is_reconciled) {
            return $this->errorResponse('Transaction is not reconciled', 422);
        }

        $transaction->update(['is_reconciled' => false]);

        return $this->successResponse($transaction, 'Transaction unreconciled successfully');
    }

    public function duplicate(Transaction $transaction): JsonResponse
    {
        $newTransaction = $transaction->replicate();
        $newTransaction->reference_number = $this->generateReferenceNumber();
        $newTransaction->transaction_date = now()->format('Y-m-d');
        $newTransaction->is_reconciled = false;
        $newTransaction->created_by = auth()->id();
        $newTransaction->save();

        // Duplicate details
        foreach ($transaction->details as $detail) {
            $newDetail = $detail->replicate();
            $newDetail->transaction_id = $newTransaction->id;
            $newDetail->save();
        }

        $newTransaction->load(['details.account', 'createdBy']);

        return $this->successResponse($newTransaction, 'Transaction duplicated successfully', 201);
    }

    private function generateReferenceNumber(): string
    {
        $lastTransaction = Transaction::where('company_id', auth()->user()->company_id)
            ->latest('id')
            ->first();

        $number = $lastTransaction ? (int)substr($lastTransaction->reference_number, -6) + 1 : 1;

        return 'TXN-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }
}