<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceDetail extends Model
{
    use HasFactory;

    protected $table = 'invoices_details';

    protected $fillable = [
        'invoice_id',
        'product_code',
        'description',
        'quantity',
        'unit',
        'unit_price',
        'discount_percentage',
        'discount_amount',
        'subtotal',
        'tax_rate',
        'tax_amount',
        'total'
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'discount_percentage' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    // Relationships
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_code', 'code');
    }

    // Helper methods
    public function calculateAmounts()
    {
        $this->subtotal = $this->quantity * $this->unit_price;
        
        if ($this->discount_percentage > 0) {
            $this->discount_amount = $this->subtotal * ($this->discount_percentage / 100);
        }
        
        $subtotalAfterDiscount = $this->subtotal - $this->discount_amount;
        
        if ($this->tax_rate > 0) {
            $this->tax_amount = $subtotalAfterDiscount * ($this->tax_rate / 100);
        }
        
        $this->total = $subtotalAfterDiscount + $this->tax_amount;
        
        return $this;
    }
}