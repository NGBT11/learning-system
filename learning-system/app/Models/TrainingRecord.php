<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingRecord extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_id',
        'group_id',
        'status',
        'completion_date',
        'next_training_date',
        'certificate_number',
        'note',
    ];

    protected $casts = [
        'completion_date' => 'date',
        'next_training_date' => 'date',
    ];

    // Связи
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function program()
    {
        return $this->hasOneThrough(Program::class, Group::class, 'id', 'id', 'group_id', 'program_id');
    }

    // Accessor для статуса (человекопонятный вид)
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'enrolled' => 'Зачислен',
            'studying' => 'Обучается',
            'completed' => 'Прошёл обучение',
            'expelled' => 'Отчислен',
            default => 'Неизвестно',
        };
    }

    // Скоуп для завершённых записей
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    // Скоуп для нуждающихся в повторном обучении
    public function scopeNeedsRetraining($query, $daysThreshold = 120)
    {
        return $query->where('status', 'completed')
                     ->whereNotNull('next_training_date')
                     ->where('next_training_date', '<=', now()->addDays($daysThreshold));
    }
}