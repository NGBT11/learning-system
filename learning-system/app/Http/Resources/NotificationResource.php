<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $nextDate = Carbon::parse($this->next_training_date);
        $today = Carbon::today();
        
        // diffInDays с параметром false возвращает отрицательное число, если дата уже прошла (просрочено)
        $daysLeft = $today->diffInDays($nextDate, false); 

        // Логика цветовой индикации из ТЗ
        if ($daysLeft > 120) {
            $color = 'green';
        } elseif ($daysLeft >= 60) {
            $color = 'yellow';
        } else {
            $color = 'red';
        }

        return [
            'id' => $this->id,
            'employee_name' => $this->employee->full_name,
            'organization_name' => $this->employee->organization?->full_name ?? 'Физическое лицо',
            'program_name' => $this->group->program->name,
            'last_completion_date' => $this->completion_date?->format('d.m.Y'),
            'next_training_date' => $nextDate->format('d.m.Y'),
            'days_left' => $daysLeft, // Отрицательное число означает просрочку
            'color' => $color,
        ];
    }
}