<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrganizationResource;
use App\Models\Organization;
use App\Services\XlsxWriterService;
use App\Support\ExportFormatter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;

class OrganizationController extends Controller
{
    // 1. Получить список организаций (с пагинацией и поиском)
    public function index(Request $request): AnonymousResourceCollection
    {
        // Сортировка по дате изменения (новые сверху)
        $organizations = $this->filteredQuery($request)
            ->orderBy('updated_at', 'desc')
            ->paginate(15);

        return OrganizationResource::collection($organizations);
    }

    /**
     * Выборка организаций с учётом поиска — общая для списка и выгрузки.
     */
    private function filteredQuery(Request $request)
    {
        $query = Organization::query();

        // Поиск по наименованию или ИНН
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'ilike', "%{$search}%")
                  ->orWhere('short_name', 'ilike', "%{$search}%")
                  ->orWhere('inn', 'ilike', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * Экспорт организаций в Excel с учётом поиска.
     */
    public function export(Request $request)
    {
        $organizations = $this->filteredQuery($request)
            ->orderBy('full_name')
            ->get();

        $writer = new XlsxWriterService('Организации');
        $writer->autoSizeColumns();

        $writer->addRow([
            'Полное наименование', 'Краткое наименование', 'ИНН', 'КПП',
            'Юридический адрес', 'Контактное лицо', 'Телефон',
        ], true);

        foreach ($organizations as $organization) {
            $writer->addRow([
                ExportFormatter::text($organization->full_name),
                ExportFormatter::text($organization->short_name),
                ExportFormatter::text($organization->inn),
                ExportFormatter::text($organization->kpp),
                ExportFormatter::text($organization->legal_address),
                ExportFormatter::text($organization->contact_person_name),
                ExportFormatter::text($organization->contact_phone),
            ]);
        }

        return $this->downloadXlsx($writer, 'organizations_export_');
    }

    // 2. Создать новую организацию
    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'inn' => 'nullable|string|max:12',
            'kpp' => 'nullable|string|max:9',
            'ogrn' => 'nullable|string|max:15',
            'legal_address' => 'nullable|string',
            'actual_address' => 'nullable|string',
            'contact_phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'contact_person_name' => 'nullable|string|max:255',
            'contact_person_position' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        // Добавляем данные аудита автоматически
        $validated['created_by'] = Auth::id();
        $validated['updated_by'] = Auth::id();

        $organization = Organization::create($validated);

        return new OrganizationResource($organization);
    }

    // 3. Получить одну организацию
    public function show(Organization $organization)
    {
        // Загружаем связанные данные (сотрудников и авторов изменений)
        $organization->load(['employees', 'creator', 'updater']);
        
        return new OrganizationResource($organization);
    }

    // 4. Обновить организацию
    public function update(Request $request, Organization $organization)
    {
        $validated = $request->validate([
            'full_name' => 'sometimes|required|string|max:255',
            'short_name' => 'nullable|string|max:255',
            'inn' => 'nullable|string|max:12',
            'kpp' => 'nullable|string|max:9',
            'ogrn' => 'nullable|string|max:15',
            'legal_address' => 'nullable|string',
            'actual_address' => 'nullable|string',
            'contact_phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'contact_person_name' => 'nullable|string|max:255',
            'contact_person_position' => 'nullable|string|max:255',
            'note' => 'nullable|string',
        ]);

        $validated['updated_by'] = Auth::id();

        $organization->update($validated);

        return new OrganizationResource($organization);
    }

    // 5. Логическое удаление организации (Soft Delete)
    public function destroy(Organization $organization)
    {
        $organization->delete(); // Благодаря SoftDeletes это просто поставит дату в deleted_at

        return response()->json(['message' => 'Организация успешно удалена'], 200);
    }
}