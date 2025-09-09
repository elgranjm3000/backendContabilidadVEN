<?php

namespace App\Http\Controllers\Api;

use App\Models\Account;
use App\Models\Invoice;
use App\Models\Transaction;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends BaseController
{
    public function balanceSheet(Request $request): JsonResponse
    {
        $date = $request->date ?? now()->format('Y-m-d');
        $companyId = auth()->user()->company_id;

        $accounts = Account::where('company_id', $companyId)
            ->whereIn('type', ['asset', 'liability', 'equity'])
            ->with(['transactionDetails' => function($q) use ($date) {
                $q->whereHas('transaction', function($query) use ($date) {
                    $query->where('transaction_date', '<=', $date);
                });
            }])
            ->get();

        $balanceSheet = [
            'assets' => [],
            'liabilities' => [],
            'equity' => [],
            'totals' => [
                'assets' => 0,
                'liabilities' => 0,
                'equity' => 0
            ]
        ];

        foreach ($accounts as $account) {
            $debits = $account->transactionDetails->sum('debit');
            $credits = $account->transactionDetails->sum('credit');

            if ($debits > 0 || $credits > 0) {
                $balance = $debits - $credits;
                
                $trialBalance['accounts'][] = [
                    'id' => $account->id,
                    'code' => $account->code,
                    'name' => $account->name,
                    'type' => $account->type,
                    'debits' => $debits,
                    'credits' => $credits,
                    'balance' => $balance,
                    'debit_balance' => $balance > 0 ? $balance : 0,
                    'credit_balance' => $balance < 0 ? abs($balance) : 0
                ];

                $trialBalance['totals']['debits'] += $debits;
                $trialBalance['totals']['credits'] += $credits;
            }
        }

        return $this->successResponse($trialBalance);
    }

    public function accountsReceivable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $asOfDate = $request->date ?? now()->format('Y-m-d');

        $invoices = Invoice::where('company_id', $companyId)
            ->where('type', 'sale')
            ->whereIn('status', ['pending', 'overdue'])
            ->where('invoice_date', '<=', $asOfDate)
            ->with(['customer:id,name'])
            ->get();

        $receivables = [];
        $totalReceivable = 0;

        foreach ($invoices as $invoice) {
            $remainingAmount = $invoice->total_amount - $invoice->paid_amount;
            
            if ($remainingAmount > 0) {
                $daysOverdue = $invoice->due_date ? 
                    now()->diffInDays($invoice->due_date, false) : 0;

                $receivables[] = [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'customer' => $invoice->customer,
                    'invoice_date' => $invoice->invoice_date,
                    'due_date' => $invoice->due_date,
                    'total_amount' => $invoice->total_amount,
                    'paid_amount' => $invoice->paid_amount,
                    'remaining_amount' => $remainingAmount,
                    'days_overdue' => $daysOverdue,
                    'aging_bucket' => $this->getAgingBucket($daysOverdue)
                ];

                $totalReceivable += $remainingAmount;
            }
        }

        // Group by aging buckets
        $agingSummary = [
            'current' => 0,
            '1-30' => 0,
            '31-60' => 0,
            '61-90' => 0,
            'over_90' => 0
        ];

        foreach ($receivables as $receivable) {
            $agingSummary[$receivable['aging_bucket']] += $receivable['remaining_amount'];
        }

        return $this->successResponse([
            'receivables' => $receivables,
            'total_receivable' => $totalReceivable,
            'aging_summary' => $agingSummary,
            'as_of_date' => $asOfDate
        ]);
    }

    public function accountsPayable(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $asOfDate = $request->date ?? now()->format('Y-m-d');

        $invoices = Invoice::where('company_id', $companyId)
            ->where('type', 'purchase')
            ->whereIn('status', ['pending', 'overdue'])
            ->where('invoice_date', '<=', $asOfDate)
            ->with(['supplier:id,name'])
            ->get();

        $payables = [];
        $totalPayable = 0;

        foreach ($invoices as $invoice) {
            $remainingAmount = $invoice->total_amount - $invoice->paid_amount;
            
            if ($remainingAmount > 0) {
                $daysOverdue = $invoice->due_date ? 
                    now()->diffInDays($invoice->due_date, false) : 0;

                $payables[] = [
                    'invoice_id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'supplier' => $invoice->supplier,
                    'invoice_date' => $invoice->invoice_date,
                    'due_date' => $invoice->due_date,
                    'total_amount' => $invoice->total_amount,
                    'paid_amount' => $invoice->paid_amount,
                    'remaining_amount' => $remainingAmount,
                    'days_overdue' => $daysOverdue,
                    'aging_bucket' => $this->getAgingBucket($daysOverdue)
                ];

                $totalPayable += $remainingAmount;
            }
        }

        // Group by aging buckets
        $agingSummary = [
            'current' => 0,
            '1-30' => 0,
            '31-60' => 0,
            '61-90' => 0,
            'over_90' => 0
        ];

        foreach ($payables as $payable) {
            $agingSummary[$payable['aging_bucket']] += $payable['remaining_amount'];
        }

        return $this->successResponse([
            'payables' => $payables,
            'total_payable' => $totalPayable,
            'aging_summary' => $agingSummary,
            'as_of_date' => $asOfDate
        ]);
    }

    public function salesSummary(Request $request): JsonResponse
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');
        $companyId = auth()->user()->company_id;

        $sales = Invoice::where('company_id', $companyId)
            ->where('type', 'sale')
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->with(['customer:id,name'])
            ->get();

        $summary = [
            'total_sales' => $sales->sum('total_amount'),
            'total_invoices' => $sales->count(),
            'paid_sales' => $sales->where('status', 'paid')->sum('total_amount'),
            'pending_sales' => $sales->whereIn('status', ['pending', 'overdue'])->sum('total_amount'),
            'average_invoice' => $sales->count() > 0 ? $sales->avg('total_amount') : 0,
            'by_status' => [
                'draft' => $sales->where('status', 'draft')->sum('total_amount'),
                'pending' => $sales->where('status', 'pending')->sum('total_amount'),
                'paid' => $sales->where('status', 'paid')->sum('total_amount'),
                'overdue' => $sales->where('status', 'overdue')->sum('total_amount'),
                'cancelled' => $sales->where('status', 'cancelled')->sum('total_amount'),
            ],
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ]
        ];

        return $this->successResponse($summary);
    }

    public function dashboardStats(Request $request): JsonResponse
    {
        $companyId = auth()->user()->company_id;
        $currentMonth = now()->startOfMonth();
        $lastMonth = now()->subMonth()->startOfMonth();

        $stats = [
            'invoices' => [
                'total' => Invoice::where('company_id', $companyId)->count(),
                'pending' => Invoice::where('company_id', $companyId)->where('status', 'pending')->count(),
                'overdue' => Invoice::where('company_id', $companyId)->overdue()->count(),
                'this_month' => Invoice::where('company_id', $companyId)
                    ->where('invoice_date', '>=', $currentMonth)->count(),
            ],
            'customers' => [
                'total' => Customer::where('company_id', $companyId)->count(),
                'active' => Customer::where('company_id', $companyId)->where('is_active', true)->count(),
            ],
            'suppliers' => [
                'total' => Supplier::where('company_id', $companyId)->count(),
                'active' => Supplier::where('company_id', $companyId)->where('is_active', true)->count(),
            ],
            'revenue' => [
                'this_month' => Invoice::where('company_id', $companyId)
                    ->where('type', 'sale')
                    ->where('status', 'paid')
                    ->where('invoice_date', '>=', $currentMonth)
                    ->sum('total_amount'),
                'last_month' => Invoice::where('company_id', $companyId)
                    ->where('type', 'sale')
                    ->where('status', 'paid')
                    ->whereBetween('invoice_date', [$lastMonth, $currentMonth])
                    ->sum('total_amount'),
                'pending' => Invoice::where('company_id', $companyId)
                    ->where('type', 'sale')
                    ->whereIn('status', ['pending', 'overdue'])
                    ->sum('total_amount'),
            ],
            'payments' => [
                'this_month' => Payment::where('company_id', $companyId)
                    ->where('status', 'completed')
                    ->where('payment_date', '>=', $currentMonth)
                    ->sum('amount'),
                'pending' => Payment::where('company_id', $companyId)
                    ->where('status', 'pending')
                    ->sum('amount'),
            ]
        ];

        return $this->successResponse($stats);
    }

    private function getAgingBucket(int $daysOverdue): string
    {
        if ($daysOverdue <= 0) return 'current';
        if ($daysOverdue <= 30) return '1-30';
        if ($daysOverdue <= 60) return '31-60';
        if ($daysOverdue <= 90) return '61-90';
        return 'over_90';
    }
}