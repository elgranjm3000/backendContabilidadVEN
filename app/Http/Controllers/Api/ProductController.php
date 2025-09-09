<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Product::class, 'product');
    }

    public function index(Request $request): JsonResponse
    {
        $products = Product::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['incomeAccount:id,name,code', 'expenseAccount:id,name,code'])
            ->when($request->search, function($q) use ($request) {
                $q->search($request->search);
            })
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->when($request->tax_category, fn($q) => $q->where('tax_category', $request->tax_category))
            ->when($request->low_stock, fn($q) => $q->lowStock())
            ->orderBy('name')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($products);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;

        $product = Product::create($data);
        $product->load(['incomeAccount:id,name,code', 'expenseAccount:id,name,code']);

        return $this->successResponse($product, 'Product created successfully', 201);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load([
            'incomeAccount:id,name,code', 
            'expenseAccount:id,name,code',
            'invoiceDetails' => function($query) {
                $query->with('invoice:id,invoice_number,invoice_date,type')
                      ->latest()
                      ->limit(10);
            }
        ]);

        $product->profit_margin = $product->profit_margin;
        $product->is_low_stock = $product->isLowStock();

        return $this->successResponse($product);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product->update($request->validated());
        $product->load(['incomeAccount:id,name,code', 'expenseAccount:id,name,code']);

        return $this->successResponse($product, 'Product updated successfully');
    }

    public function destroy(Product $product): JsonResponse
    {
        // Check if product is used in any invoice details
        if ($product->invoiceDetails()->exists()) {
            return $this->errorResponse('Cannot delete product that has been used in invoices', 422);
        }

        $product->delete();

        return $this->successResponse(null, 'Product deleted successfully');
    }

    public function updateStock(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'quantity' => ['required', 'numeric'],
            'type' => ['required', 'in:add,subtract,set'],
            'notes' => ['nullable', 'string']
        ]);

        if (!$product->track_inventory) {
            return $this->errorResponse('Product does not track inventory', 422);
        }

        $oldQuantity = $product->stock_quantity;

        switch ($request->type) {
            case 'add':
                $product->stock_quantity += $request->quantity;
                break;
            case 'subtract':
                $product->stock_quantity -= $request->quantity;
                break;
            case 'set':
                $product->stock_quantity = $request->quantity;
                break;
        }

        $product->save();

        // Log stock movement (you could create a StockMovement model for this)
        
        return $this->successResponse([
            'old_quantity' => $oldQuantity,
            'new_quantity' => $product->stock_quantity,
            'change' => $product->stock_quantity - $oldQuantity
        ], 'Stock updated successfully');
    }

    public function lowStock(Request $request): JsonResponse
    {
        $products = Product::query()
            ->where('company_id', auth()->user()->company_id)
            ->lowStock()
            ->with(['incomeAccount:id,name,code', 'expenseAccount:id,name,code'])
            ->orderBy('stock_quantity')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($products);
    }

    public function categories(Request $request): JsonResponse
    {
        $categories = Product::where('company_id', auth()->user()->company_id)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();

        return $this->successResponse($categories);
    }
}