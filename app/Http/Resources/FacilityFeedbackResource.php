<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FacilityFeedbackResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'feedback_id' => $this->id,
            'uuid' => $this->uuid,
            'map_location_id' => $this->map_location_id,
            'place_name' => $this->mapLocation?->place_name,
            'categories' => $this->categories ?? [],
            'note' => $this->note,
            'photo_url' => $this->photo_url,
            'status' => $this->status,
            'evaluation_note' => $this->evaluation_note,
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
