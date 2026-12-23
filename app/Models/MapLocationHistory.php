<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MapLocationHistory extends Model
{
    protected $fillable = [
        'map_location_id',
        'facility_feedback_id',
        'changed_by',
        'action',
        'before_data',
        'after_data',
        'note',
    ];

    protected $casts = [
        'before_data' => 'array',
        'after_data' => 'array',
    ];

    public function mapLocation(): BelongsTo
    {
        return $this->belongsTo(MapLocation::class);
    }

    public function feedback(): BelongsTo
    {
        return $this->belongsTo(FacilityFeedback::class, 'facility_feedback_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
