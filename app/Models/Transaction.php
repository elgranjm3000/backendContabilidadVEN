<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'transaction_date',
        'reference_number',
        'description',
        'type',
        'total_amount',
        'is_reconciled',
        'created_by'
    ];

    protected $casts = [
        'transaction_date' => 'date',
        'total_amount' => 'decimal:2',
        'is_reconciled' => 'boolean',
    ];

    // Relationships
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function bankTransactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    public function taxRetentions(): HasMany
    {
        return $this->hasMany(TaxRetention::class);
    }

    // Scopes
    public function scopeOfType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeReconciled($query)
    {
        return $query->where('is_reconciled', true);
    }

    public function scopeUnreconciled($query)
    {
        return $query->where('is_reconciled', false);
    }

    public function scopeForDateRange($query, $startDate, $endDate)
    {
        return $query->whereBetween('transaction_date', [$startDate, $endDate]);
    }

    // Helper methods
    public function isBalanced()
    {
        $totalDebits = $this->details()->sum('debit');
        $totalCredits = $this->details()->sum('credit');
        
        return abs($totalDebits - $totalCredits) < 0.01;
    }

    public function getTotalDebitsAttribute()
    {
        return $this->details()->sum('debit');
    }

    public function getTotalCreditsAttribute()
    {
        return $this->details()->sum('credit');
    }
}