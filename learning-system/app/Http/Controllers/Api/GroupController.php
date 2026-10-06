<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GroupResource;
use App\Http\Resources\TrainingRecordResource;
use App\Models\Employee;
use App\Models\Group;
use App\Models\TrainingRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GroupController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Group::with(['program']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'ilike', "%{$search}%");
        }

        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $query->orderBy('start_date', 'desc');
        return GroupResource::collection($query->paginate(15));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'program_id' => 'required|exists:programs,id',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'status' => 'required|in:enrolling,in_progress,completed,canceled',
            'note' => 'nullable|string',
        ]);

        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();

        return new GroupResource(Group::create($validated));
    }

    public function show(Group $group)
    {
        // Загружаем группу со всеми вложенными данными для детального просмотра
        $group->load([
            'program', 
            'trainingRecords.employee.organization',
            'contracts'
        ]);
        return new GroupResource($group);
    }

    public function update(Request $request, Group $group)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'start_date' => 'sometimes|required|date',
            'end_date' => 'nullable|date|after:start_date',
            'status' => 'sometimes|required|in:enrolling,in_progress,completed,canceled',
            'note' => 'nullable|string',
        ]);

        $validated['updated_by'] = Auth::id();
        $group->update($validated);

        return new GroupResource($group->fresh(['program']));
    }

    public function destroy(Group $group)
    {
        $group->delete();
        return response()->json(['message' => 'Группа удалена'], 200);
    }

    /**
     * Зачисление сотрудника в группу
     */
    public function enroll(Request $request, Group $group)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        // Проверка 1: Сотрудник не должен быть уволен
        if ($employee->status === 'fired') {
            return response()->json(['message' => 'Нельзя зачислить уволенного сотрудника'], 422);
        }

        // Проверка 2: Дублирование зачисления
        $exists = TrainingRecord::where('group_id', $group->id)
                                ->where('employee_id', $employee->id)
                                ->exists();
        if ($exists) {
            return response()->json(['message' => 'Сотрудник уже зачислен в эту группу'], 422);
        }

        // Создание записи об обучении
        $record = TrainingRecord::create([
            'group_id' => $group->id,
            'employee_id' => $employee->id,
            'status' => 'enrolled',
        ]);

        return new TrainingRecordResource($record->load('employee.organization'));
    }

    /**
     * Отчисление сотрудника из группы
     */
    public function unenroll(Group $group, TrainingRecord $record)
    {
        if ($record->group_id !== $group->id) {
            return response()->json(['message' => 'Запись не относится к этой группе'], 404);
        }
        
        $record->delete(); // Soft delete
        return response()->json(['message' => 'Сотрудник отчислен'], 200);
    }
}