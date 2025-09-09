<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// TaxRetention Model
class TaxRetention extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'invoice_id',
        'transaction_id',
        'retention_type',
        'retention_number',
        'retention_date',
        'entity_name',
        'entity_identification',
        'entity_type',
        'base_amount',
        'retention_rate',
        'retention_amount',
        'concept',
        'status',
        'declaration_date',
        'declaration_reference'
    ];

    protected $casts = [
        'retention_date' => 'date',
        'declaration_date' => 'date',
        'base_amount' => 'decimal:2',
        'retention_rate' => 'decimal:2',
        'retention_amount' => 'decimal:2',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('retention_type', $type);
    }

    public function scopeOfStatus($query, $status)
    {
        return $query->where('status', $status);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeDeclared($query)
    {
        return $query->where('status', 'declared');
    }
}
