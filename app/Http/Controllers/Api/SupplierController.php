<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreSupplierRequest;
use App\Http\Requests\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupplierController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Supplier::class, 'supplier');
    }

    public function index(Request $request): JsonResponse
    {
        $suppliers = Supplier::query()
            ->where('company_id', auth()->user()->company_id)
            ->when($request->search, function($q) use ($request) {
                $q->search($request->search);
            })
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->supplier_type, fn($q) => $q->where('supplier_type', $request->supplier_type))
            ->when($request->identification_type, fn($q) => $q->where('identification_type', $request->identification_type))
            ->when($request->is_retention_agent !== null, fn($q) => $q->where('is_retention_agent', $request->boolean('is_retention_agent')))
            ->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($suppliers);
    }

    public function store(StoreSupplierRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;

        $supplier = Supplier::create($data);

        return $this->successResponse($supplier, 'Supplier created successfully', 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        $supplier->load(['invoices' => function($query) {
            $query->latest()->limit(10);
        }]);

        $supplier->total_owed = $supplier->total_owed;

        return $this->successResponse($supplier);
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): JsonResponse
    {
        $supplier->update($request->validated());

        return $this->successResponse($supplier, 'Supplier updated successfully');
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        // Check if supplier has pending invoices
        if ($supplier->invoices()->whereIn('status', ['pending', 'overdue'])->exists()) {
            return $this->errorResponse('Cannot delete supplier with pending invoices', 422);
        }

        $supplier->delete();

        return $this->successResponse(null, 'Supplier deleted successfully');
    }

    public function invoices(Supplier $supplier, Request $request): JsonResponse
    {
        $invoices = $supplier->invoices()
            ->with(['createdBy:id,name'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->from_date, fn($q) => $q->where('invoice_date', '>=', $request->from_date))
            ->when($request->to_date, fn($q) => $q->where('invoice_date', '<=', $request->to_date))
            ->latest('invoice_date')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($invoices);
    }

    public function stats(Supplier $supplier): JsonResponse
    {
        $stats = [
            'total_invoices' => $supplier->invoices()->count(),
            'pending_invoices' => $supplier->invoices()->where('status', 'pending')->count(),
            'overdue_invoices' => $supplier->invoices()->overdue()->count(),
            'total_owed' => $supplier->total_owed,
            'total_purchases' => $supplier->invoices()->where('status', 'paid')->sum('total_amount'),
            'average_invoice' => $supplier->invoices()->avg('total_amount'),
        ];

        return $this->successResponse($stats);
    }
}