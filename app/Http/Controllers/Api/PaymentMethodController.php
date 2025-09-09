<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StorePaymentMethodRequest;
use App\Http\Requests\UpdatePaymentMethodRequest;
use App\Models\PaymentMethod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentMethodController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(PaymentMethod::class, 'paymentMethod');
    }

    public function index(Request $request): JsonResponse
    {
        $paymentMethods = PaymentMethod::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['account:id,name,code'])
            ->when($request->search, function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%");
            })
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->requires_reference !== null, fn($q) => $q->where('requires_reference', $request->boolean('requires_reference')))
            ->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($paymentMethods);
    }

    public function store(StorePaymentMethodRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;

        $paymentMethod = PaymentMethod::create($data);
        $paymentMethod->load(['account:id,name,code']);

        return $this->successResponse($paymentMethod, 'Payment method created successfully', 201);
    }

    public function show(PaymentMethod $paymentMethod): JsonResponse
    {
        $paymentMethod->load([
            'account:id,name,code',
            'payments' => function($query) {
                $query->latest()->limit(10);
            }
        ]);

        // Add usage statistics
        $paymentMethod->usage_stats = [
            'total_payments' => $paymentMethod->payments()->count(),
            'total_amount' => $paymentMethod->payments()->where('status', 'completed')->sum('amount'),
            'this_month_payments' => $paymentMethod->payments()
                ->where('payment_date', '>=', now()->startOfMonth())
                ->count(),
            'this_month_amount' => $paymentMethod->payments()
                ->where('payment_date', '>=', now()->startOfMonth())
                ->where('status', 'completed')
                ->sum('amount')
        ];

        return $this->successResponse($paymentMethod);
    }

    public function update(UpdatePaymentMethodRequest $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $paymentMethod->update($request->validated());
        $paymentMethod->load(['account:id,name,code']);

        return $this->successResponse($paymentMethod, 'Payment method updated successfully');
    }

    public function destroy(PaymentMethod $paymentMethod): JsonResponse
    {
        // Check if payment method has payments
        if ($paymentMethod->payments()->exists()) {
            return $this->errorResponse('Cannot delete payment method with existing payments', 422);
        }

        $paymentMethod->delete();

        return $this->successResponse(null, 'Payment method deleted successfully');
    }

    public function activate(PaymentMethod $paymentMethod): JsonResponse
    {
        $paymentMethod->update(['is_active' => true]);

        return $this->successResponse($paymentMethod, 'Payment method activated successfully');
    }

    public function deactivate(PaymentMethod $paymentMethod): JsonResponse
    {
        $paymentMethod->update(['is_active' => false]);

        return $this->successResponse($paymentMethod, 'Payment method deactivated successfully');
    }

    public function types(): JsonResponse
    {
        $types = [
            'cash' => 'Cash',
            'bank_transfer' => 'Bank Transfer',
            'check' => 'Check',
            'credit_card' => 'Credit Card',
            'debit_card' => 'Debit Card',
            'digital_wallet' => 'Digital Wallet',
            'crypto' => 'Cryptocurrency'
        ];

        return $this->successResponse($types);
    }

    public function byType(Request $request, string $type): JsonResponse
    {
        $paymentMethods = PaymentMethod::where('company_id', auth()->user()->company_id)
            ->where('type', $type)
            ->active()
            ->with(['account:id,name,code'])
            ->orderBy('name')
            ->get();

        return $this->successResponse($paymentMethods);
    }

    public function stats(PaymentMethod $paymentMethod, Request $request): JsonResponse
    {
        $startDate = $request->start_date ?? now()->startOfMonth();
        $endDate = $request->end_date ?? now()->endOfMonth();

        $payments = $paymentMethod->payments()
            ->whereBetween('payment_date', [$startDate, $endDate])
            ->get();

        $stats = [
            'payment_method' => $paymentMethod->only(['id', 'name', 'type']),
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'totals' => [
                'count' => $payments->count(),
                'total_amount' => $payments->where('status', 'completed')->sum('amount'),
                'pending_amount' => $payments->where('status', 'pending')->sum('amount'),
                'failed_amount' => $payments->where('status', 'failed')->sum('amount'),
                'cancelled_amount' => $payments->where('status', 'cancelled')->sum('amount')
            ],
            'by_status' => [
                'completed' => [
                    'count' => $payments->where('status', 'completed')->count(),
                    'amount' => $payments->where('status', 'completed')->sum('amount')
                ],
                'pending' => [
                    'count' => $payments->where('status', 'pending')->count(),
                    'amount' => $payments->where('status', 'pending')->sum('amount')
                ],
                'failed' => [
                    'count' => $payments->where('status', 'failed')->count(),
                    'amount' => $payments->where('status', 'failed')->sum('amount')
                ],
                'cancelled' => [
                    'count' => $payments->where('status', 'cancelled')->count(),
                    'amount' => $payments->where('status', 'cancelled')->sum('amount')
                ]
            ],
            'average_payment' => $payments->where('status', 'completed')->avg('amount') ?? 0,
            'success_rate' => $payments->count() > 0 ? 
                ($payments->where('status', 'completed')->count() / $payments->count()) * 100 : 0
        ];

        return $this->successResponse($stats);
    }

    public function configuration(PaymentMethod $paymentMethod): JsonResponse
    {
        // Return configuration template based on payment method type
        $configurations = [
            'cash' => [
                'requires_change_calculation' => false,
                'default_denomination' => null
            ],
            'bank_transfer' => [
                'bank_account_id' => null,
                'requires_confirmation' => true,
                'auto_reconcile' => false
            ],
            'check' => [
                'requires_check_number' => true,
                'requires_bank_info' => true,
                'hold_days' => 3
            ],
            'credit_card' => [
                'processor' => null,
                'merchant_id' => null,
                'fee_percentage' => 0,
                'requires_authorization' => true
            ],
            'debit_card' => [
                'processor' => null,
                'merchant_id' => null,
                'fee_percentage' => 0,
                'requires_pin' => true
            ],
            'digital_wallet' => [
                'provider' => null,
                'account_id' => null,
                'fee_percentage' => 0,
                'requires_verification' => true
            ],
            'crypto' => [
                'currency' => null,
                'wallet_address' => null,
                'network' => null,
                'confirmations_required' => 6
            ]
        ];

        $defaultConfig = $configurations[$paymentMethod->type] ?? [];
        $currentConfig = $paymentMethod->configuration ?? [];

        return $this->successResponse([
            'current_configuration' => $currentConfig,
            'default_configuration' => $defaultConfig,
            'merged_configuration' => array_merge($defaultConfig, $currentConfig)
        ]);
    }
}