<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FacilityConfirmationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'confirmation_id' => $this->id,
            'uuid' => $this->uuid,
            'map_location_id' => $this->map_location_id,
            'status' => $this->status,
            'comment' => $this->comment,
            'photo_url' => $this->photo_url,
            'crdt_clock' => $this->crdt_clock,
            'crdt_node_id' => $this->crdt_node_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
