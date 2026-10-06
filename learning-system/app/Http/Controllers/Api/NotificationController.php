<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\NotificationResource;
use App\Models\TrainingRecord;
use App\Services\XlsxWriterService;
use App\Support\ExportFormatter;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $records = $this->filteredQuery($request)->paginate(15);

        return NotificationResource::collection($records);
    }

    /**
     * Экспорт уведомлений о повторном обучении в Excel
     * с учётом выбранного фильтра срочности.
     */
    public function export(Request $request)
    {
        $records = $this->filteredQuery($request)->get();

        $writer = new XlsxWriterService('Уведомления');
        $writer->autoSizeColumns();

        $writer->addRow([
            'ФИО сотрудника', 'Организация', 'Программа обучения',
            'Дата последнего обучения', 'Дата следующего обучения',
            'Дней осталось', 'Статус срочности',
        ], true);

        foreach ($records as $record) {
            // diffInDays с параметром false даёт отрицательное число для просроченных дат
            $daysLeft = (int) Carbon::today()->diffInDays(Carbon::parse($record->next_training_date), false);

            $writer->addRow([
                ExportFormatter::text($record->employee?->full_name),
                ExportFormatter::text($record->employee?->organization?->full_name ?? 'Физическое лицо'),
                ExportFormatter::text($record->group?->program?->name),
                ExportFormatter::date($record->completion_date),
                ExportFormatter::date($record->next_training_date),
                $daysLeft,
                self::urgencyText($daysLeft),
            ]);
        }

        return $this->downloadXlsx($writer, 'notifications_export_');
    }

    /**
     * Базовая выборка уведомлений: завершённые обучения активных сотрудников
     * и фильтр по цвету. Общая для списка и выгрузки.
     */
    private function filteredQuery(Request $request)
    {
        $query = TrainingRecord::with([
            'employee.organization',
            'group.program'
        ])
        ->where('status', 'completed')
        ->whereNotNull('next_training_date')
        // Фильтр: сотрудник должен быть активен (не уволен и не удален)
        ->whereHas('employee', function ($q) {
            $q->where('status', 'active');
        });

        // Опциональный фильтр по цвету (если фронтенд захочет показать только "красные")
        if ($request->filled('color')) {
            $color = $request->input('color');
            $today = now()->startOfDay();

            $query->where(function ($q) use ($color, $today) {
                if ($color === 'red') {
                    $q->where('next_training_date', '<=', $today->copy()->addDays(59));
                } elseif ($color === 'yellow') {
                    $q->whereBetween('next_training_date', [$today->copy()->addDays(60), $today->copy()->addDays(120)]);
                } elseif ($color === 'green') {
                    $q->where('next_training_date', '>', $today->copy()->addDays(120));
                }
            });
        }

        // Сортировка: сначала самые срочные (ближайшие даты)
        return $query->orderBy('next_training_date', 'asc');
    }

    /**
     * Текстовый статус срочности — те же пороги, что в NotificationResource
     * и в интерфейсе: красный, жёлтый, зелёный.
     */
    private static function urgencyText(int $daysLeft): string
    {
        return match (true) {
            $daysLeft > 120 => 'Запланировано',
            $daysLeft >= 60 => 'Скоро',
            default => 'Срочно',
        };
    }
}
