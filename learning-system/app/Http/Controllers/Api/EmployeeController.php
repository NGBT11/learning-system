<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Services\XlsxWriterService;
use App\Support\ExportFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EmployeeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $employees = $this->filteredQuery($request)
            ->with(['organization', 'educations'])
            ->orderBy('last_name', 'asc')
            ->paginate(15);

        return EmployeeResource::collection($employees);
    }

    /**
     * Выборка сотрудников с учётом фильтров списка: статус, поиск по ФИО, организация.
     * Общая для списка и экспорта, чтобы фильтры не расходились.
     */
    private function filteredQuery(Request $request)
    {
        $query = Employee::query();

        // Если статус не передан — показываем только активных.
        // Пустой статус (вариант «Все» в интерфейсе) отключает фильтр.
        if ($request->has('status')) {
            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }
        } else {
            $query->where('status', 'active');
        }

        // Поиск по ФИО
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('last_name', 'ilike', "%{$search}%")
                  ->orWhere('first_name', 'ilike', "%{$search}%")
                  ->orWhere('middle_name', 'ilike', "%{$search}%");
            });
        }

        // Фильтр по организации
        if ($request->filled('organization_id')) {
            $query->where('organization_id', $request->input('organization_id'));
        }

        return $query;
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'organization_id' => 'nullable|exists:organizations,id',
            'last_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'position' => 'nullable|string|max:255',
            'status' => 'required|in:active,fired',
            'fired_date' => 'nullable|date',
            'educations' => 'nullable|array',
            'educations.*.level' => 'required_with:educations|in:higher,secondary_special,secondary_general,other',
            'educations.*.institution' => 'required_with:educations|string|max:255',
            'educations.*.graduation_year' => 'required_with:educations|integer|min:1900|max:' . (date('Y') + 10),
            'educations.*.specialty' => 'required_with:educations|string|max:255',
        ]);

        return DB::transaction(function () use ($validated) {
            $validated['created_by'] = Auth::id();
            $validated['updated_by'] = Auth::id();

            if ($validated['status'] === 'fired' && empty($validated['fired_date'])) {
                $validated['fired_date'] = now()->toDateString();
            }

            $educationsData = $validated['educations'] ?? [];
            unset($validated['educations']);

            $employee = Employee::create($validated);

            foreach ($educationsData as $edu) {
                $employee->educations()->create($edu);
            }

            return new EmployeeResource($employee->fresh(['organization', 'educations']));
        });
    }

    public function show(Employee $employee)
    {
        $employee->load(['organization', 'educations', 'creator', 'updater']);
        return new EmployeeResource($employee);
    }

    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'organization_id' => 'nullable|exists:organizations,id',
            'last_name' => 'sometimes|required|string|max:255',
            'first_name' => 'sometimes|required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'birth_date' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'position' => 'nullable|string|max:255',
            'status' => 'sometimes|required|in:active,fired',
            'fired_date' => 'nullable|date',
        ]);

        $validated['updated_by'] = Auth::id();

        if (($validated['status'] ?? null) === 'fired' && empty($validated['fired_date'])) {
            $validated['fired_date'] = now()->toDateString();
        }

        $employee->update($validated);

        return new EmployeeResource($employee->fresh(['organization', 'educations']));
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();
        return response()->json(['message' => 'Сотрудник успешно удалён'], 200);
    }

    /**
     * Экспорт списка сотрудников в Excel с учётом фильтров списка.
     */
    public function export(Request $request)
    {
        $employees = $this->filteredQuery($request)
            ->with('organization')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $writer = new XlsxWriterService('Сотрудники');
        $writer->autoSizeColumns();

        $writer->addRow([
            'Фамилия', 'Имя', 'Отчество', 'Организация', 'Должность', 'Телефон', 'Статус',
        ], true);

        foreach ($employees as $employee) {
            $writer->addRow([
                ExportFormatter::text($employee->last_name),
                ExportFormatter::text($employee->first_name),
                ExportFormatter::text($employee->middle_name),
                ExportFormatter::text($employee->organization?->full_name ?? 'Физ. лицо'),
                ExportFormatter::text($employee->position),
                ExportFormatter::text($employee->phone),
                $employee->status === 'active' ? 'Активен' : 'Уволен',
            ]);
        }

        return $this->downloadXlsx($writer, 'employees_export_');
    }
}