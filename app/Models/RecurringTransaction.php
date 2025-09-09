<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany; 

class RecurringTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'description',
        'frequency',
        'start_date',
        'end_date',
        'next_occurrence',
        'transaction_template',
        'is_active',
        'occurrences_created',
        'max_occurrences',
        'created_by'
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'next_occurrence' => 'date',
        'transaction_template' => 'array',
        'is_active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDue($query)
    {
        return $query->where('next_occurrence', '<=', now())
                    ->where('is_active', true);
    }

    public function calculateNextOccurrence()
    {
        $current = $this->next_occurrence;
        
        switch ($this->frequency) {
            case 'daily':
                return $current->addDay();
            case 'weekly':
                return $current->addWeek();
            case 'monthly':
                return $current->addMonth();
            case 'quarterly':
                return $current->addMonths(3);
            case 'yearly':
                return $current->addYear();
            default:
                return $current;
        }
    }

    public function shouldCreateOccurrence()
    {
        if (!$this->is_active) return false;
        if ($this->next_occurrence->isFuture()) return false;
        if ($this->end_date && $this->next_occurrence->isAfter($this->end_date)) return false;
        if ($this->max_occurrences && $this->occurrences_created >= $this->max_occurrences) return false;

        return true;
    }
}