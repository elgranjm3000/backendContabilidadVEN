<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreTaxRateRequest;
use App\Http\Requests\UpdateTaxRateRequest;
use App\Models\TaxRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaxRateController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(TaxRate::class, 'taxRate');
    }

    public function index(Request $request): JsonResponse
    {
        $taxRates = TaxRate::query()
            ->where('company_id', auth()->user()->company_id)
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('name', 'like', "%{$request->search}%")
                          ->orWhere('concept', 'like', "%{$request->search}%");
                });
            })
            ->when($request->tax_type, fn($q) => $q->where('tax_type', $request->tax_type))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->effective_date, function($q) use ($request) {
                $q->effective($request->effective_date);
            })
            ->orderBy('tax_type')
            ->orderBy('name')
            ->paginate($request->per_page ?? 15);

        // Add effectiveness status for each tax rate
        $taxRates->getCollection()->transform(function ($taxRate) use ($request) {
            $checkDate = $request->effective_date ?? now();
            $taxRate->is_currently_effective = $taxRate->isEffective($checkDate);
            return $taxRate;
        });

        return $this->paginatedResponse($taxRates);
    }

    public function store(StoreTaxRateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;

        $taxRate = TaxRate::create($data);
        $taxRate->is_currently_effective = $taxRate->isEffective();

        return $this->successResponse($taxRate, 'Tax rate created successfully', 201);
    }

    public function show(TaxRate $taxRate): JsonResponse
    {
        $taxRate->is_currently_effective = $taxRate->isEffective();

        return $this->successResponse($taxRate);
    }

    public function update(UpdateTaxRateRequest $request, TaxRate $taxRate): JsonResponse
    {
        $taxRate->update($request->validated());
        $taxRate->is_currently_effective = $taxRate->isEffective();

        return $this->successResponse($taxRate, 'Tax rate updated successfully');
    }

    public function destroy(TaxRate $taxRate): JsonResponse
    {
        // You might want to add checks if this tax rate is used in any invoices
        // For now, we'll allow deletion but in production you might want to soft delete
        
        $taxRate->delete();

        return $this->successResponse(null, 'Tax rate deleted successfully');
    }

    public function effective(Request $request): JsonResponse
    {
        $date = $request->date ?? now();
        
        $taxRates = TaxRate::where('company_id', auth()->user()->company_id)
            ->active()
            ->effective($date)
            ->orderBy('tax_type')
            ->orderBy('name')
            ->get();

        return $this->successResponse($taxRates);
    }

    public function byType(Request $request, string $type): JsonResponse
    {
        $request->validate([
            'date' => ['nullable', 'date']
        ]);

        $date = $request->date ?? now();
        
        $taxRates = TaxRate::where('company_id', auth()->user()->company_id)
            ->where('tax_type', $type)
            ->active()
            ->effective($date)
            ->orderBy('name')
            ->get();

        return $this->successResponse($taxRates);
    }

    public function categories(Request $request): JsonResponse
    {
        $taxType = $request->tax_type;
        
        $query = TaxRate::where('company_id', auth()->user()->company_id)
            ->whereNotNull('category');
            
        if ($taxType) {
            $query->where('tax_type', $taxType);
        }
        
        $categories = $query->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        return $this->successResponse($categories);
    }

    public function types(): JsonResponse
    {
        $types = TaxRate::where('company_id', auth()->user()->company_id)
            ->distinct()
            ->pluck('tax_type')
            ->sort()
            ->values();

        return $this->successResponse($types);
    }

    public function activate(TaxRate $taxRate): JsonResponse
    {
        $taxRate->update(['is_active' => true]);

        return $this->successResponse($taxRate, 'Tax rate activated successfully');
    }

    public function deactivate(TaxRate $taxRate): JsonResponse
    {
        $taxRate->update(['is_active' => false]);

        return $this->successResponse($taxRate, 'Tax rate deactivated successfully');
    }

    public function calculateTax(Request $request): JsonResponse
    {
        $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'tax_rate_id' => ['required', 'integer', 'exists:tax_rates,id'],
            'date' => ['nullable', 'date']
        ]);

        $taxRate = TaxRate::where('company_id', auth()->user()->company_id)
            ->findOrFail($request->tax_rate_id);

        $date = $request->date ?? now();
        
        if (!$taxRate->isEffective($date)) {
            return $this->errorResponse('Tax rate is not effective for the specified date', 422);
        }

        $taxAmount = ($request->amount * $taxRate->rate) / 100;
        $totalAmount = $request->amount + $taxAmount;

        return $this->successResponse([
            'base_amount' => $request->amount,
            'tax_rate' => $taxRate->rate,
            'tax_amount' => round($taxAmount, 2),
            'total_amount' => round($totalAmount, 2),
            'tax_rate_info' => [
                'id' => $taxRate->id,
                'name' => $taxRate->name,
                'type' => $taxRate->tax_type,
                'rate' => $taxRate->rate
            ]
        ]);
    }
}