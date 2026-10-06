<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'short_name' => $this->short_name,
            'inn' => $this->inn,
            'kpp' => $this->kpp,
            'ogrn' => $this->ogrn,
            'legal_address' => $this->legal_address,
            'actual_address' => $this->actual_address,
            'contact_phone' => $this->contact_phone,
            'email' => $this->email,
            'contact_person_name' => $this->contact_person_name,
            'contact_person_position' => $this->contact_person_position,
            'note' => $this->note,
            'employees_count' => $this->whenLoaded('employees', fn() => $this->employees->count()),
            'created_by_name' => $this->whenLoaded('creator', fn() => $this->creator?->name),
            'updated_by_name' => $this->whenLoaded('updater', fn() => $this->updater?->name),
            'created_at' => $this->created_at?->format('d.m.Y H:i'),
            'updated_at' => $this->updated_at?->format('d.m.Y H:i'),
        ];
    }
}