<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\Group;
use PhpOffice\PhpWord\TemplateProcessor;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ContractGenerationService
{
    public function generate(Group $group): Contract
    {
        // 1. Проверяем наличие шаблона
        $templatePath = storage_path('templates/contract_template.docx');
        if (!file_exists($templatePath)) {
            throw new \Exception('Шаблон договора не найден: ' . $templatePath);
        }

        // 2. Инициализируем процессор шаблонов
        $template = new TemplateProcessor($templatePath);

        // 3. Собираем данные
        $organization = $group->trainingRecords()->first()?->employee?->organization;
        $orgName = $organization ? $organization->full_name : 'Физическое лицо';
        $orgInn = $organization ? ($organization->inn ?? 'б/н') : 'б/н';
        
        $students = $group->trainingRecords()->with('employee')->get();
        $studentsCount = $students->count();
        $costPerStudent = $group->program->cost;
        $totalCost = $costPerStudent * $studentsCount;

        // Формируем список студентов (нумерованный)
        $studentsList = "";
        foreach ($students as $index => $record) {
            $emp = $record->employee;
            $studentsList .= ($index + 1) . ". " . $emp->full_name . " (" . ($emp->position ?? 'Должность не указана') . ")\n";
        }

        // Генерируем номер договора (например: Д-2026-0001)
        $contractNumber = 'Д-' . now()->format('Y') . '-' . str_pad((Contract::count() + 1), 4, '0', STR_PAD_LEFT);

        // 4. Заменяем плейсхолдеры в шаблоне
        $template->setValue('contract_number', $contractNumber);
        $template->setValue('current_date', now()->format('d.m.Y'));
        $template->setValue('organization_name', $orgName);
        $template->setValue('organization_inn', $orgInn);
        $template->setValue('program_name', $group->program->name);
        $template->setValue('cost_per_student', number_format($costPerStudent, 2, ',', ' '));
        $template->setValue('students_count', (string)$studentsCount);
        $template->setValue('total_cost', number_format($totalCost, 2, ',', ' '));
        $template->setValue('students_list', trim($studentsList));

        // 5. Сохраняем сгенерированный файл
        $fileName = 'contract_' . Str::uuid() . '.docx';
        $savePath = storage_path('app/public/contracts/' . $group->id);
        
        if (!is_dir($savePath)) {
            mkdir($savePath, 0777, true);
        }

        $fullFilePath = $savePath . '/' . $fileName;
        $template->saveAs($fullFilePath);

        // 6. Создаём запись в БД
        $contract = Contract::create([
            'group_id' => $group->id,
            'contract_number' => $contractNumber,
            'total_cost' => $totalCost,
            'file_path_docx' => 'contracts/' . $group->id . '/' . $fileName,
            'created_by' => auth()->id(),
        ]);

        return $contract;
    }
}