<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreTaxRetentionRequest;
use App\Http\Requests\UpdateTaxRetentionRequest;
use App\Models\TaxRetention;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxRetentionController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(TaxRetention::class, 'taxRetention');
    }

    public function index(Request $request): JsonResponse
    {
        $taxRetentions = TaxRetention::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['invoice:id,invoice_number,type', 'transaction:id,reference_number'])
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('retention_number', 'like', "%{$request->search}%")
                          ->orWhere('entity_name', 'like', "%{$request->search}%")
                          ->orWhere('entity_identification', 'like', "%{$request->search}%");
                });
            })
            ->when($request->retention_type, fn($q) => $q->where('retention_type', $request->retention_type))
            ->when($request->entity_type, fn($q) => $q->where('entity_type', $request->entity_type))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->from_date, fn($q) => $q->where('retention_date', '>=', $request->from_date))
            ->when($request->to_date, fn($q) => $q->where('retention_date', '<=', $request->to_date))
            ->when($request->invoice_id, fn($q) => $q->where('invoice_id', $request->invoice_id))
            ->latest('retention_date')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($taxRetentions);
    }

    public function store(StoreTaxRetentionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;
        $data['retention_number'] = $this->generateRetentionNumber($data['retention_type']);

        // Calculate retention amount if not provided
        if (!isset($data['retention_amount'])) {
            $data['retention_amount'] = ($data['base_amount'] * $data['retention_rate']) / 100;
        }

        $taxRetention = TaxRetention::create($data);
        $taxRetention->load(['invoice', 'transaction']);

        return $this->successResponse($taxRetention, 'Tax retention created successfully', 201);
    }

    public function show(TaxRetention $taxRetention): JsonResponse
    {
        $taxRetention->load(['invoice', 'transaction']);

        return $this->successResponse($taxRetention);
    }

    public function update(UpdateTaxRetentionRequest $request, TaxRetention $taxRetention): JsonResponse
    {
        if ($taxRetention->status === 'declared') {
            return $this->errorResponse('Cannot update declared tax retention', 422);
        }

        $data = $request->validated();

        // Recalculate retention amount if base amount or rate changed
        if (isset($data['base_amount']) || isset($data['retention_rate'])) {
            $baseAmount = $data['base_amount'] ?? $taxRetention->base_amount;
            $retentionRate = $data['retention_rate'] ?? $taxRetention->retention_rate;
            $data['retention_amount'] = ($baseAmount * $retentionRate) / 100;
        }

        $taxRetention->update($data);
        $taxRetention->load(['invoice', 'transaction']);

        return $this->successResponse($taxRetention, 'Tax retention updated successfully');
    }

    public function destroy(TaxRetention $taxRetention): JsonResponse
    {
        if ($taxRetention->status === 'declared') {
            return $this->errorResponse('Cannot delete declared tax retention', 422);
        }

        $taxRetention->delete();

        return $this->successResponse(null, 'Tax retention deleted successfully');
    }

    public function declare(TaxRetention $taxRetention, Request $request): JsonResponse
    {
        $request->validate([
            'declaration_date' => ['required', 'date'],
            'declaration_reference' => ['required', 'string', 'max:150']
        ]);

        if ($taxRetention->status === 'declared') {
            return $this->errorResponse('Tax retention is already declared', 422);
        }

        $taxRetention->update([
            'status' => 'declared',
            'declaration_date' => $request->declaration_date,
            'declaration_reference' => $request->declaration_reference
        ]);

        return $this->successResponse($taxRetention, 'Tax retention declared successfully');
    }

    public function markAsPaid(TaxRetention $taxRetention): JsonResponse
    {
        if ($taxRetention->status !== 'declared') {
            return $this->errorResponse('Tax retention must be declared before marking as paid', 422);
        }

        $taxRetention->update(['status' => 'paid']);

        return $this->successResponse($taxRetention, 'Tax retention marked as paid successfully');
    }

    public function undeclare(TaxRetention $taxRetention): JsonResponse
    {
        if ($taxRetention->status === 'paid') {
            return $this->errorResponse('Cannot undeclare paid tax retention', 422);
        }

        $taxRetention->update([
            'status' => 'pending',
            'declaration_date' => null,
            'declaration_reference' => null
        ]);

        return $this->successResponse($taxRetention, 'Tax retention undeclared successfully');
    }

    public function summary(Request $request): JsonResponse
    {
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'retention_type' => ['nullable', 'in:iva,islr'],
            'entity_type' => ['nullable', 'in:customer,supplier']
        ]);

        $startDate = $request->from_date ?? now()->startOfMonth();
        $endDate = $request->to_date ?? now()->endOfMonth();

        $query = TaxRetention::where('company_id', auth()->user()->company_id)
            ->whereBetween('retention_date', [$startDate, $endDate]);

        if ($request->retention_type) {
            $query->where('retention_type', $request->retention_type);
        }

        if ($request->entity_type) {
            $query->where('entity_type', $request->entity_type);
        }

        $retentions = $query->get();

        $summary = [
            'period' => [
                'from_date' => $startDate,
                'to_date' => $endDate
            ],
            'totals' => [
                'count' => $retentions->count(),
                'base_amount' => $retentions->sum('base_amount'),
                'retention_amount' => $retentions->sum('retention_amount')
            ],
            'by_type' => [
                'iva' => [
                    'count' => $retentions->where('retention_type', 'iva')->count(),
                    'base_amount' => $retentions->where('retention_type', 'iva')->sum('base_amount'),
                    'retention_amount' => $retentions->where('retention_type', 'iva')->sum('retention_amount')
                ],
                'islr' => [
                    'count' => $retentions->where('retention_type', 'islr')->count(),
                    'base_amount' => $retentions->where('retention_type', 'islr')->sum('base_amount'),
                    'retention_amount' => $retentions->where('retention_type', 'islr')->sum('retention_amount')
                ]
            ],
            'by_status' => [
                'pending' => [
                    'count' => $retentions->where('status', 'pending')->count(),
                    'retention_amount' => $retentions->where('status', 'pending')->sum('retention_amount')
                ],
                'declared' => [
                    'count' => $retentions->where('status', 'declared')->count(),
                    'retention_amount' => $retentions->where('status', 'declared')->sum('retention_amount')
                ],
                'paid' => [
                    'count' => $retentions->where('status', 'paid')->count(),
                    'retention_amount' => $retentions->where('status', 'paid')->sum('retention_amount')
                ]
            ],
            'by_entity_type' => [
                'customer' => [
                    'count' => $retentions->where('entity_type', 'customer')->count(),
                    'retention_amount' => $retentions->where('entity_type', 'customer')->sum('retention_amount')
                ],
                'supplier' => [
                    'count' => $retentions->where('entity_type', 'supplier')->count(),
                    'retention_amount' => $retentions->where('entity_type', 'supplier')->sum('retention_amount')
                ]
            ]
        ];

        return $this->successResponse($summary);
    }

    public function calculateRetention(Request $request): JsonResponse
    {
        $request->validate([
            'base_amount' => ['required', 'numeric', 'min:0'],
            'retention_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'retention_type' => ['required', 'in:iva,islr']
        ]);

        $retentionAmount = ($request->base_amount * $request->retention_rate) / 100;
        $netAmount = $request->base_amount - $retentionAmount;

        return $this->successResponse([
            'base_amount' => $request->base_amount,
            'retention_rate' => $request->retention_rate,
            'retention_type' => $request->retention_type,
            'retention_amount' => round($retentionAmount, 2),
            'net_amount' => round($netAmount, 2)
        ]);
    }

    private function generateRetentionNumber(string $type): string
    {
        $prefix = strtoupper($type);
        $lastRetention = TaxRetention::where('company_id', auth()->user()->company_id)
            ->where('retention_type', $type)
            ->latest('id')
            ->first();

        $number = $lastRetention ? (int)substr($lastRetention->retention_number, -6) + 1 : 1;

        return $prefix . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }
}