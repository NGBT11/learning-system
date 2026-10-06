<?php

namespace App\Observers;

use App\Models\TrainingRecord;
use Carbon\Carbon;

class TrainingRecordObserver
{
    /**
     * Срабатывает при обновлении записи об обучении
     */
    public function updating(TrainingRecord $record): void
    {
        // Проверяем, что статус изменился именно на "completed" (Прошёл обучение)
        if ($record->isDirty('status') && $record->status === 'completed') {
            
            $program = $record->group->program;
            
            // Определяем количество месяцев для повторного обучения
            $months = match($program->retraining_period_type) {
                '1_year' => 12,
                '3_years' => 36,
                '5_years' => 60,
                'custom' => $program->retraining_period_months,
                default => null,
            };

            // Если период задан, рассчитываем дату
            if ($months) {
                // Если дата прохождения не указана, используем текущую дату
                $completionDate = $record->completion_date ?? now();
                
                // Рассчитываем дату следующего обучения
                $record->next_training_date = Carbon::parse($completionDate)->addMonths($months);
            }
        }
    }
}