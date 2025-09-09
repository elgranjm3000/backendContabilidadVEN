<?php

namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany; 

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_id',
        'budget_category_id',
        'name',
        'year',
        'month',
        'budgeted_amount',
        'actual_amount',
        'variance',
        'variance_percentage',
        'notes',
        'status'
    ];

    protected $casts = [
        'budgeted_amount' => 'decimal:2',
        'actual_amount' => 'decimal:2',
        'variance' => 'decimal:2',
        'variance_percentage' => 'decimal:2',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function budgetCategory(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class);
    }

    public function calculateVariance()
    {
        $this->variance = $this->actual_amount - $this->budgeted_amount;
        
        if ($this->budgeted_amount > 0) {
            $this->variance_percentage = ($this->variance / $this->budgeted_amount) * 100;
        } else {
            $this->variance_percentage = 0;
        }

        $this->save();
    }

    public function scopeForPeriod($query, $year, $month = null)
    {
        $query->where('year', $year);
        
        if ($month) {
            $query->where('month', $month);
        }
        
        return $query;
    }

    public function scopeOfStatus($query, $status)
    {
        return $query->where('status', $status);
    }
}