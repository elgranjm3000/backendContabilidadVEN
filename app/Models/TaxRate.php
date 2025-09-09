<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'tax_type',
        'rate',
        'category',
        'concept',
        'description',
        'is_active',
        'effective_from',
        'effective_until'
    ];

    protected $casts = [
        'rate' => 'decimal:2',
        'is_active' => 'boolean',
        'effective_from' => 'date',
        'effective_until' => 'date',
    ];

    // Relationships
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('tax_type', $type);
    }

    public function scopeEffective($query, $date = null)
    {
        $date = $date ?? now();
        
        return $query->where(function ($q) use ($date) {
            $q->whereNull('effective_from')
              ->orWhere('effective_from', '<=', $date);
        })->where(function ($q) use ($date) {
            $q->whereNull('effective_until')
              ->orWhere('effective_until', '>=', $date);
        });
    }

    // Helper methods
    public function isEffective($date = null)
    {
        $date = $date ?? now();
        
        $fromCheck = !$this->effective_from || $this->effective_from <= $date;
        $untilCheck = !$this->effective_until || $this->effective_until >= $date;
        
        return $fromCheck && $untilCheck;
    }
}