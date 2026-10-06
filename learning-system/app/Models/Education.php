<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Education extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'educations'; // ← Добавьте эту строку

    protected $fillable = [
        'employee_id',
        'level',
        'institution',
        'graduation_year',
        'specialty',
        'document_file_path',
    ];

    protected $casts = [
        'graduation_year' => 'integer',
    ];

    // Связи
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    // Accessor для уровня образования
    public function getLevelLabelAttribute(): string
    {
        return match($this->level) {
            'higher' => 'Высшее',
            'secondary_special' => 'Средне-профессиональное',
            'secondary_general' => 'Среднее общее',
            'other' => 'Иное',
            default => 'Не указано',
        };
    }
}