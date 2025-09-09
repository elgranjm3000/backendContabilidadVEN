<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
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
        'supplier_type',
        'is_retention_agent',
        'is_active',
        'additional_data'
    ];

    protected $casts = [
        'additional_data' => 'array',
        'is_retention_agent' => 'boolean',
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

    public function scopeOfType($query, $type)
    {
        return $query->where('supplier_type', $type);
    }

    public function scopeRetentionAgents($query)
    {
        return $query->where('is_retention_agent', true);
    }

    // Helper methods
    public function getTotalOwedAttribute()
    {
        return $this->invoices()
            ->whereIn('status', ['pending', 'overdue'])
            ->sum('total_amount') - $this->invoices()
            ->whereIn('status', ['pending', 'overdue'])
            ->sum('paid_amount');
    }
}