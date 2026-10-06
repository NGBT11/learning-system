<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'cost',
        'education_requirement',
        'retraining_period_type',
        'retraining_period_months',
        'duration',
        'status',
        'notification_advance_days',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'cost' => 'decimal:2',
        'retraining_period_months' => 'integer',
        'notification_advance_days' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Связи
    public function groups()
    {
        return $this->hasMany(Group::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Accessor для стоимости с форматированием
    public function getFormattedCostAttribute(): string
    {
        return number_format($this->cost, 2, ',', ' ') . ' руб.';
    }

    // Метод для получения периода в месяцах
    public function getRetrainingPeriodInMonths(): ?int
    {
        return match($this->retraining_period_type) {
            '1_year' => 12,
            '3_years' => 36,
            '5_years' => 60,
            'custom' => $this->retraining_period_months,
            default => null,
        };
    }

    // Скоуп для активных программ
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}