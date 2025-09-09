<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Invoice::class, 'invoice');
    }

    public function index(Request $request): JsonResponse
    {
        $invoices = Invoice::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['customer:id,name', 'supplier:id,name', 'createdBy:id,name'])
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->customer_id, fn($q) => $q->where('customer_id', $request->customer_id))
            ->when($request->supplier_id, fn($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->from_date, fn($q) => $q->where('invoice_date', '>=', $request->from_date))
            ->when($request->to_date, fn($q) => $q->where('invoice_date', '<=', $request->to_date))
            ->when($request->overdue, fn($q) => $q->overdue())
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('invoice_number', 'like', "%{$request->search}%")
                          ->orWhere('control_number', 'like', "%{$request->search}%")
                          ->orWhereHas('customer', fn($q) => $q->where('name', 'like', "%{$request->search}%"))
                          ->orWhereHas('supplier', fn($q) => $q->where('name', 'like', "%{$request->search}%"));
                });
            })
            ->latest('invoice_date')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($invoices);
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;
        $data['created_by'] = auth()->id();

        DB::beginTransaction();
        try {
            $invoice = Invoice::create($data);

            // Create invoice details
            if (isset($data['details'])) {
                foreach ($data['details'] as $detail) {
                    $detail['invoice_id'] = $invoice->id;
                    $invoiceDetail = $invoice->details()->create($detail);
                    $invoiceDetail->calculateAmounts();
                    $invoiceDetail->save();
                }

                // Recalculate invoice totals
                $this->recalculateInvoiceTotals($invoice);
            }

            $invoice->load(['details', 'customer', 'supplier', 'createdBy']);
            
            DB::commit();
            return $this->successResponse($invoice, 'Invoice created successfully', 201);
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error creating invoice: ' . $e->getMessage(), 500);
        }
    }

    public function show(Invoice $invoice): JsonResponse
    {
        $invoice->load([
            'details',
            'customer',
            'supplier',
            'createdBy:id,name',
            'payments.paymentMethod',
            'taxRetentions'
        ]);

        $invoice->remaining_amount = $invoice->remaining_amount;
        $invoice->is_overdue = $invoice->isOverdue();
        $invoice->is_paid = $invoice->isPaid();

        return $this->successResponse($invoice);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->status === 'paid') {
            return $this->errorResponse('Cannot update paid invoice', 422);
        }

        $data = $request->validated();

        DB::beginTransaction();
        try {
            $invoice->update($data);

            // Update details if provided
            if (isset($data['details'])) {
                // Delete existing details
                $invoice->details()->delete();

                // Create new details
                foreach ($data['details'] as $detail) {
                    $detail['invoice_id'] = $invoice->id;
                    $invoiceDetail = $invoice->details()->create($detail);
                    $invoiceDetail->calculateAmounts();
                    $invoiceDetail->save();
                }

                // Recalculate invoice totals
                $this->recalculateInvoiceTotals($invoice);
            }

            $invoice->load(['details', 'customer', 'supplier', 'createdBy']);
            
            DB::commit();
            return $this->successResponse($invoice, 'Invoice updated successfully');
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error updating invoice: ' . $e->getMessage(), 500);
        }
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        if ($invoice->status === 'paid') {
            return $this->errorResponse('Cannot delete paid invoice', 422);
        }

        if ($invoice->payments()->exists()) {
            return $this->errorResponse('Cannot delete invoice with payments', 422);
        }

        $invoice->delete();

        return $this->successResponse(null, 'Invoice deleted successfully');
    }

    public function markAsPaid(Invoice $invoice): JsonResponse
    {
        if ($invoice->status === 'paid') {
            return $this->errorResponse('Invoice is already paid', 422);
        }

        $invoice->update([
            'status' => 'paid',
            'paid_amount' => $invoice->total_amount
        ]);

        return $this->successResponse($invoice, 'Invoice marked as paid successfully');
    }

    public function cancel(Invoice $invoice): JsonResponse
    {
        if ($invoice->status === 'paid') {
            return $this->errorResponse('Cannot cancel paid invoice', 422);
        }

        $invoice->update(['status' => 'cancelled']);

        return $this->successResponse($invoice, 'Invoice cancelled successfully');
    }

    public function duplicate(Invoice $invoice): JsonResponse
    {
        $newInvoice = $invoice->replicate();
        $newInvoice->invoice_number = $this->generateInvoiceNumber($invoice->type);
        $newInvoice->status = 'draft';
        $newInvoice->paid_amount = 0;
        $newInvoice->invoice_date = now()->format('Y-m-d');
        $newInvoice->due_date = $invoice->due_date ? now()->addDays(30)->format('Y-m-d') : null;
        $newInvoice->created_by = auth()->id();
        $newInvoice->save();

        // Duplicate details
        foreach ($invoice->details as $detail) {
            $newDetail = $detail->replicate();
            $newDetail->invoice_id = $newInvoice->id;
            $newDetail->save();
        }

        $newInvoice->load(['details', 'customer', 'supplier', 'createdBy']);

        return $this->successResponse($newInvoice, 'Invoice duplicated successfully', 201);
    }

    private function recalculateInvoiceTotals(Invoice $invoice): void
    {
        $details = $invoice->details;
        
        $subtotal = $details->sum('subtotal');
        $taxAmount = $details->sum('tax_amount');
        $discountAmount = $details->sum('discount_amount');
        $totalAmount = $details->sum('total');

        $invoice->update([
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'discount_amount' => $discountAmount,
            'total_amount' => $totalAmount
        ]);
    }

    private function generateInvoiceNumber(string $type): string
    {
        $prefix = $type === 'sale' ? 'FAC' : 'COM';
        $lastInvoice = Invoice::where('company_id', auth()->user()->company_id)
            ->where('type', $type)
            ->latest('id')
            ->first();

        $number = $lastInvoice ? (int)substr($lastInvoice->invoice_number, -6) + 1 : 1;

        return $prefix . '-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }
}