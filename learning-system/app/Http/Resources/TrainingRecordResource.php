<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use App\Http\Resources\EmployeeResource;

class TrainingRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'status' => $this->status,
            'status_label' => $this->status_label,
            'completion_date' => $this->completion_date?->format('d.m.Y'),
            'next_training_date' => $this->next_training_date?->format('d.m.Y'),
        ];
    }
}