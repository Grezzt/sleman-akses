<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StoreReportRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  public function rules(): array
  {
    return [
      'uuid' => ['nullable', 'string', 'max:36'],
      'latitude' => ['required', 'numeric', 'between:-90,90'],
      'longitude' => ['required', 'numeric', 'between:-180,180'],
      'photo_url' => ['required', 'string'],
      'categories' => ['required', 'array', 'min:1'],
      'categories.*.id' => ['required', 'integer', 'exists:facility_categories,id'],
      'categories.*.available' => ['required', 'boolean'],
      'crdt_clock' => ['nullable', 'integer', 'min:0'],
      'crdt_node_id' => ['nullable', 'string', 'max:100'],
    ];
  }
}
