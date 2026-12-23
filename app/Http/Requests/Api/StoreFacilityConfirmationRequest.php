<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreFacilityConfirmationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid' => ['required', 'string', 'max:36'],
            'map_location_id' => ['required', 'integer', 'exists:map_locations,id'],
            'status' => ['required', 'in:still_valid,changed'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'photo_url' => ['nullable', 'string'],
            'crdt_clock' => ['nullable', 'integer', 'min:0'],
            'crdt_node_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
