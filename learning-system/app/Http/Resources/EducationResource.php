<?php
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EducationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'level' => $this->level,
            'level_label' => $this->level_label, // Используем наш аксессор из модели!
            'institution' => $this->institution,
            'graduation_year' => $this->graduation_year,
            'specialty' => $this->specialty,
            'document_file_path' => $this->document_file_path,
        ];
    }
}