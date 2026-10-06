<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\ProgramResource; 
use App\Http\Resources\TrainingRecordResource; 

class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'program' => new ProgramResource($this->whenLoaded('program')),
            'start_date' => $this->start_date?->format('d.m.Y'),
            'end_date' => $this->end_date?->format('d.m.Y'),
            'status' => $this->status,
            'status_label' => $this->status_label, // Из модели
            'note' => $this->note,
            'students' => TrainingRecordResource::collection($this->whenLoaded('trainingRecords')),
            'students_count' => $this->whenLoaded('trainingRecords', fn() => $this->trainingRecords->count()),
            'contracts' => $this->whenLoaded('contracts', fn() => $this->contracts->map(fn($c) => [
                'id' => $c->id,
                'number' => $c->contract_number,
                'url' => asset('storage/' . $c->file_path_docx)
            ])),
            'created_at' => $this->created_at?->format('d.m.Y H:i'),
        ];
    }
}