<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'account_id',
        'bank_name',
        'account_number',
        'account_type',
        'currency',
        'opening_balance',
        'opening_date',
        'is_active',
        'bank_details'
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'opening_date' => 'date',
        'is_active' => 'boolean',
        'bank_details' => 'array',
    ];

    // Relationships
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class);
    }

    public function bankTransactions(): HasMany
    {
        return $this->hasMany(BankTransaction::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfCurrency($query, $currency)
    {
        return $query->where('currency', $currency);
    }

    // Helper methods
    public function getCurrentBalanceAttribute()
    {
        $totalCredits = $this->bankTransactions()
            ->where('type', 'credit')
            ->sum('amount');
            
        $totalDebits = $this->bankTransactions()
            ->where('type', 'debit')
            ->sum('amount');

        return $this->opening_balance + $totalCredits - $totalDebits;
    }

    public function getFormattedAccountNumberAttribute()
    {
        return substr($this->account_number, 0, 4) . '****' . substr($this->account_number, -4);
    }
}