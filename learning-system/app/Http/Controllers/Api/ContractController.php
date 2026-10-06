<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Group;
use App\Services\ContractGenerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContractController extends Controller
{
    protected $generationService;

    public function __construct(ContractGenerationService $generationService)
    {
        $this->generationService = $generationService;
    }

    /**
     * Генерация договора для группы
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'group_id' => 'required|exists:groups,id',
        ]);

        $group = Group::with(['program', 'trainingRecords.employee.organization'])->findOrFail($validated['group_id']);

        try {
            $contract = $this->generationService->generate($group);
            
            return response()->json([
                'message' => 'Договор успешно сгенерирован',
                'contract' => [
                    'id' => $contract->id,
                    'contract_number' => $contract->contract_number,
                    'total_cost' => $contract->total_cost,
                    'download_url' => asset('storage/' . $contract->file_path_docx),
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Ошибка при генерации договора: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Получить список договоров группы
     */
    public function index(Group $group)
    {
        $contracts = $group->contracts()->orderBy('created_at', 'desc')->get()->map(function ($contract) {
            return [
                'id' => $contract->id,
                'contract_number' => $contract->contract_number,
                'total_cost' => $contract->total_cost,
                'created_at' => $contract->created_at->format('d.m.Y H:i'),
                'download_url' => asset('storage/' . $contract->file_path_docx),
            ];
        });

        return response()->json($contracts);
    }
}