<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProgramResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'cost' => $this->cost, // В модели уже скастится как decimal:2
            'education_requirement' => $this->education_requirement,
            'retraining_period_type' => $this->retraining_period_type,
            'retraining_period_months' => $this->retraining_period_months,
            'duration' => $this->duration,
            'status' => $this->status,
            'notification_advance_days' => $this->notification_advance_days,
            'groups_count' => $this->whenLoaded('groups', fn() => $this->groups->count()),
            'created_by_name' => $this->whenLoaded('creator', fn() => $this->creator?->name),
            'updated_by_name' => $this->whenLoaded('updater', fn() => $this->updater?->name),
            'created_at' => $this->created_at?->format('d.m.Y H:i'),
            'updated_at' => $this->updated_at?->format('d.m.Y H:i'),
        ];
    }
}