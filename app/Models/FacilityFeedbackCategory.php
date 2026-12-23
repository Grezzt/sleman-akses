<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacilityFeedbackCategory extends Model
{
    protected $table = 'facility_feedback_categories';

    protected $fillable = [
        'code',
        'label',
        'action_type',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
