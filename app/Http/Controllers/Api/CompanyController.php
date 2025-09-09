<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Company::class, 'company');
    }

    public function index(Request $request): JsonResponse
    {
        $companies = Company::query()
            ->when($request->search, function($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('rif', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            })
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->currency, fn($q) => $q->where('base_currency', $request->currency))
            ->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($companies);
    }

    public function store(StoreCompanyRequest $request): JsonResponse
    {
        $company = Company::create($request->validated());

        return $this->successResponse($company, 'Company created successfully', 201);
    }

    public function show(Company $company): JsonResponse
    {
        $company->load(['users:id,name,email,role']);
        
        return $this->successResponse($company);
    }

    public function update(UpdateCompanyRequest $request, Company $company): JsonResponse
    {
        $company->update($request->validated());

        return $this->successResponse($company, 'Company updated successfully');
    }

    public function destroy(Company $company): JsonResponse
    {
        $company->delete();

        return $this->successResponse(null, 'Company deleted successfully');
    }

    public function stats(Company $company): JsonResponse
    {
        $stats = [
            'total_users' => $company->users()->count(),
            'total_customers' => $company->customers()->count(),
            'total_suppliers' => $company->suppliers()->count(),
            'total_invoices' => $company->invoices()->count(),
            'pending_invoices' => $company->invoices()->where('status', 'pending')->count(),
            'overdue_invoices' => $company->invoices()->overdue()->count(),
            'total_revenue' => $company->invoices()
                ->where('type', 'sale')
                ->where('status', 'paid')
                ->sum('total_amount'),
            'pending_revenue' => $company->invoices()
                ->where('type', 'sale')
                ->where('status', 'pending')
                ->sum('total_amount'),
        ];

        return $this->successResponse($stats);
    }
}