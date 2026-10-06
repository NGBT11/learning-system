<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name, // Аксессор из модели
            'last_name' => $this->last_name,
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'birth_date' => $this->birth_date?->format('d.m.Y'),
            'phone' => $this->phone,
            'email' => $this->email,
            'position' => $this->position,
            'status' => $this->status,
            'fired_date' => $this->fired_date?->format('d.m.Y'),
            'organization' => new OrganizationResource($this->whenLoaded('organization')),
            'educations' => EducationResource::collection($this->whenLoaded('educations')),
            'created_by_name' => $this->whenLoaded('creator', fn() => $this->creator?->name),
            'updated_by_name' => $this->whenLoaded('updater', fn() => $this->updater?->name),
            'created_at' => $this->created_at?->format('d.m.Y H:i'),
            'updated_at' => $this->updated_at?->format('d.m.Y H:i'),
        ];
    }
}