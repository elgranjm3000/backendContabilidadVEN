<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'identification',
        'identification_type',
        'email',
        'phone',
        'address',
        'city',
        'state',
        'postal_code',
        'country',
        'tax_category',
        'credit_limit',
        'is_active',
        'additional_data'
    ];

    protected $casts = [
        'additional_data' => 'array',
        'credit_limit' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    // Relationships
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('email', 'like', "%{$search}%")
              ->orWhere('identification', 'like', "%{$search}%");
        });
    }

    // Helper methods
    public function getTotalDebtAttribute()
    {
        return $this->invoices()
            ->whereIn('status', ['pending', 'overdue'])
            ->sum('total_amount') - $this->invoices()
            ->whereIn('status', ['pending', 'overdue'])
            ->sum('paid_amount');
    }

    public function getAvailableCreditAttribute()
    {
        return $this->credit_limit - $this->total_debt;
    }
}