<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'groups'; // Важно! 'groups' — зарезервированное слово

    protected $fillable = [
        'program_id',
        'name',
        'start_date',
        'end_date',
        'status',
        'note',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Связи
    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function trainingRecords()
    {
        return $this->hasMany(TrainingRecord::class);
    }

    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'training_records')
                    ->withPivot('status', 'completion_date', 'next_training_date', 'certificate_number')
                    ->withTimestamps();
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    // Accessor для статуса (человекопонятный вид)
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'enrolling' => 'Набор',
            'in_progress' => 'Идёт обучение',
            'completed' => 'Завершена',
            'canceled' => 'Отменена',
            default => 'Неизвестно',
        };
    }

    // Скоуп для групп в наборе
    public function scopeEnrolling($query)
    {
        return $query->where('status', 'enrolling');
    }
}