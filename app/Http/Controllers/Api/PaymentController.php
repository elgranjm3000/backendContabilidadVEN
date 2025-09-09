<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Models\Payment;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentController extends BaseController
{
    public function __construct()
    {
        $this->authorizeResource(Payment::class, 'payment');
    }

    public function index(Request $request): JsonResponse
    {
        $payments = Payment::query()
            ->where('company_id', auth()->user()->company_id)
            ->with(['invoice', 'paymentMethod', 'createdBy:id,name'])
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->payment_method_id, fn($q) => $q->where('payment_method_id', $request->payment_method_id))
            ->when($request->invoice_id, fn($q) => $q->where('invoice_id', $request->invoice_id))
            ->when($request->from_date, fn($q) => $q->where('payment_date', '>=', $request->from_date))
            ->when($request->to_date, fn($q) => $q->where('payment_date', '<=', $request->to_date))
            ->when($request->search, function($q) use ($request) {
                $q->where(function($query) use ($request) {
                    $query->where('payment_number', 'like', "%{$request->search}%")
                          ->orWhere('reference', 'like', "%{$request->search}%")
                          ->orWhereHas('invoice', fn($q) => $q->where('invoice_number', 'like', "%{$request->search}%"));
                });
            })
            ->latest('payment_date')
            ->paginate($request->per_page ?? 15);

        return $this->paginatedResponse($payments);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['company_id'] = auth()->user()->company_id;
        $data['created_by'] = auth()->id();
        $data['payment_number'] = $this->generatePaymentNumber();

        DB::beginTransaction();
        try {
            $payment = Payment::create($data);

            // Update invoice paid amount if invoice is specified
            if ($payment->invoice_id) {
                $this->updateInvoicePaidAmount($payment->invoice);
            }

            $payment->load(['invoice', 'paymentMethod', 'createdBy']);
            
            DB::commit();
            return $this->successResponse($payment, 'Payment created successfully', 201);
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error creating payment: ' . $e->getMessage(), 500);
        }
    }

    public function show(Payment $payment): JsonResponse
    {
        $payment->load(['invoice', 'paymentMethod', 'createdBy']);
        $payment->amount_in_base_currency = $payment->amount_in_base_currency;

        return $this->successResponse($payment);
    }

    public function update(UpdatePaymentRequest $request, Payment $payment): JsonResponse
    {
        if ($payment->status === 'completed') {
            return $this->errorResponse('Cannot update completed payment', 422);
        }

        $oldInvoiceId = $payment->invoice_id;
        $oldAmount = $payment->amount;

        DB::beginTransaction();
        try {
            $payment->update($request->validated());

            // Update old invoice if it changed
            if ($oldInvoiceId && $oldInvoiceId !== $payment->invoice_id) {
                $oldInvoice = Invoice::find($oldInvoiceId);
                if ($oldInvoice) {
                    $this->updateInvoicePaidAmount($oldInvoice);
                }
            }

            // Update new invoice
            if ($payment->invoice_id) {
                $this->updateInvoicePaidAmount($payment->invoice);
            }

            $payment->load(['invoice', 'paymentMethod', 'createdBy']);
            
            DB::commit();
            return $this->successResponse($payment, 'Payment updated successfully');
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error updating payment: ' . $e->getMessage(), 500);
        }
    }

    public function destroy(Payment $payment): JsonResponse
    {
        if ($payment->status === 'completed') {
            return $this->errorResponse('Cannot delete completed payment', 422);
        }

        DB::beginTransaction();
        try {
            $invoiceId = $payment->invoice_id;
            
            $payment->delete();

            // Update invoice paid amount
            if ($invoiceId) {
                $invoice = Invoice::find($invoiceId);
                if ($invoice) {
                    $this->updateInvoicePaidAmount($invoice);
                }
            }
            
            DB::commit();
            return $this->successResponse(null, 'Payment deleted successfully');
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error deleting payment: ' . $e->getMessage(), 500);
        }
    }

    public function complete(Payment $payment): JsonResponse
    {
        if ($payment->status === 'completed') {
            return $this->errorResponse('Payment is already completed', 422);
        }

        DB::beginTransaction();
        try {
            $payment->update(['status' => 'completed']);

            if ($payment->invoice_id) {
                $this->updateInvoicePaidAmount($payment->invoice);
            }

            DB::commit();
            return $this->successResponse($payment, 'Payment completed successfully');
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error completing payment: ' . $e->getMessage(), 500);
        }
    }

    public function cancel(Payment $payment): JsonResponse
    {
        if ($payment->status === 'completed') {
            return $this->errorResponse('Cannot cancel completed payment', 422);
        }

        DB::beginTransaction();
        try {
            $payment->update(['status' => 'cancelled']);

            if ($payment->invoice_id) {
                $this->updateInvoicePaidAmount($payment->invoice);
            }

            DB::commit();
            return $this->successResponse($payment, 'Payment cancelled successfully');
        } catch (\Exception $e) {
            DB::rollback();
            return $this->errorResponse('Error cancelling payment: ' . $e->getMessage(), 500);
        }
    }

    private function updateInvoicePaidAmount(Invoice $invoice): void
    {
        $totalPaid = $invoice->payments()
            ->where('status', 'completed')
            ->sum('amount');

        $invoice->update(['paid_amount' => $totalPaid]);

        // Update status based on paid amount
        if ($totalPaid >= $invoice->total_amount) {
            $invoice->update(['status' => 'paid']);
        } elseif ($totalPaid > 0) {
            $invoice->update(['status' => 'pending']);
        }
    }

    private function generatePaymentNumber(): string
    {
        $lastPayment = Payment::where('company_id', auth()->user()->company_id)
            ->latest('id')
            ->first();

        $number = $lastPayment ? (int)substr($lastPayment->payment_number, -6) + 1 : 1;

        return 'PAG-' . str_pad($number, 6, '0', STR_PAD_LEFT);
    }
}