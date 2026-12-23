<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'uuid' => ['nullable', 'string', 'max:36'],
            'map_location_id' => ['required', 'integer', 'exists:map_locations,id'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => [
                'string',
                'max:50',
                Rule::exists('facility_feedback_categories', 'code')->where('is_active', true),
            ],
            'note' => ['nullable', 'string', 'max:1500'],
            'photo_url' => ['nullable', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'crdt_clock' => ['nullable', 'integer', 'min:0'],
            'crdt_node_id' => ['nullable', 'string', 'max:100'],
        ];
    }
}
