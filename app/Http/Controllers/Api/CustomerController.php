<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Customer::class, 'customer');
    }

    public function index(Request $request): JsonResponse
    {
        $customers = Customer::query()
            ->where('company_id', auth()->user()->company_id)
            ->when($request->search, function($q) use ($request) {
                $q->search($request->search);
            })
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->tax_category, fn($q) => $q->where('tax_category', $request->tax_category))
            ->when($request->identification_type, fn($q) => $q->where('identification_type', $request->identification_type))
            ->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($customers);
    }

    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;

        $customer = Customer::create($data);

        return $this->successResponse($customer, 'Customer created successfully', 201);
    }

    public function show(Customer $customer): JsonResponse
    {
        $customer->load(['invoices' => function($query) {
            $query->latest()->limit(10);
        }]);

        $customer->total_debt = $customer->total_debt;
        $customer->available_credit = $customer->available_credit;

        return $this->successResponse($customer);
    }

    public function update(UpdateCustomerRequest $request, Customer $customer): JsonResponse
    {
        $customer->update($request->validated());

        return $this->successResponse($customer, 'Customer updated successfully');
    }

    public function destroy(Customer $customer): JsonResponse
    {
        // Check if customer has pending invoices
        if ($customer->invoices()->whereIn('status', ['pending', 'overdue'])->exists()) {
            return $this->errorResponse('Cannot delete customer with pending invoices', 422);
        }

        $customer->delete();

        return $this->successResponse(null, 'Customer deleted successfully');
    }

    public function invoices(Customer $customer, Request $request): JsonResponse
    {
        $invoices = $customer->invoices()
            ->with(['createdBy:id,name'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->from_date, fn($q) => $q->where('invoice_date', '>=', $request->from_date))
            ->when($request->to_date, fn($q) => $q->where('invoice_date', '<=', $request->to_date))
            ->latest('invoice_date')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($invoices);
    }

    public function stats(Customer $customer): JsonResponse
    {
        $stats = [
            'total_invoices' => $customer->invoices()->count(),
            'pending_invoices' => $customer->invoices()->where('status', 'pending')->count(),
            'overdue_invoices' => $customer->invoices()->overdue()->count(),
            'total_debt' => $customer->total_debt,
            'available_credit' => $customer->available_credit,
            'total_sales' => $customer->invoices()->where('status', 'paid')->sum('total_amount'),
            'average_invoice' => $customer->invoices()->avg('total_amount'),
        ];

        return $this->successResponse($stats);
    }
}