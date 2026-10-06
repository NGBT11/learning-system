<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgramResource;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class ProgramController extends Controller
{
    // 1. Получить список программ (с пагинацией, поиском и фильтром по статусу)
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Program::query();

        // Поиск по названию или описанию
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('description', 'ilike', "%{$search}%");
            });
        }

        // Фильтр по статусу (active / archive)
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        $query->orderBy('created_at', 'desc');
        $programs = $query->paginate(15);

        return ProgramResource::collection($programs);
    }

    // 2. Создать новую программу
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'cost' => 'required|numeric|min:0',
            'education_requirement' => 'nullable|in:none,secondary_special,higher',
            'retraining_period_type' => 'required|in:none,1_year,3_years,5_years,custom',
            'retraining_period_months' => 'nullable|integer|min:1',
            'duration' => 'nullable|string|max:255',
            'status' => 'required|in:active,archive',
            'notification_advance_days' => 'nullable|integer|min:1',
        ]);

        // Если выбран произвольный срок, но месяцы не указаны, ставим 0
        if ($validated['retraining_period_type'] === 'custom' && empty($validated['retraining_period_months'])) {
            $validated['retraining_period_months'] = 1;
        }
        // Если НЕ произвольный срок, обнуляем поле месяцев
        if ($validated['retraining_period_type'] !== 'custom') {
            $validated['retraining_period_months'] = null;
        }

        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();

        $program = Program::create($validated);

        return new ProgramResource($program);
    }

    // 3. Получить одну программу
    public function show(Program $program)
    {
        $program->load(['groups', 'creator', 'updater']);
        return new ProgramResource($program);
    }

    // 4. Обновить программу
    public function update(Request $request, Program $program)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'cost' => 'sometimes|required|numeric|min:0',
            'education_requirement' => 'nullable|in:none,secondary_special,higher',
            'retraining_period_type' => 'sometimes|required|in:none,1_year,3_years,5_years,custom',
            'retraining_period_months' => 'nullable|integer|min:1',
            'duration' => 'nullable|string|max:255',
            'status' => 'sometimes|required|in:active,archive',
            'notification_advance_days' => 'nullable|integer|min:1',
        ]);

        if ($validated['retraining_period_type'] === 'custom' && empty($validated['retraining_period_months'])) {
            $validated['retraining_period_months'] = 1;
        }
        if (isset($validated['retraining_period_type']) && $validated['retraining_period_type'] !== 'custom') {
            $validated['retraining_period_months'] = null;
        }

        $validated['updated_by'] = Auth::id();

        $program->update($validated);

        return new ProgramResource($program);
    }

    // 5. Логическое удаление
    public function destroy(Program $program)
    {
        $program->delete();
        return response()->json(['message' => 'Программа успешно удалена'], 200);
    }
}