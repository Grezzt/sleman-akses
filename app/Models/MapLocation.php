<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MapLocation extends Model
{
    protected $fillable = [
        'validation_id',
        'place_name',
        'address',
        'status',
        'facility_type',
        'photo_url',
        'inactive_at',
        'inactive_reason',
        'inactive_feedback_id',
        'community_recommended_at',
        'latitude',
        'longitude',
        'publish_date',
    ];

    protected $casts = [
        'publish_date' => 'datetime',
        'inactive_at' => 'datetime',
        'community_recommended_at' => 'datetime',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function validation(): BelongsTo
    {
        return $this->belongsTo(Validation::class);
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(FacilityFeedback::class);
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(FacilityConfirmation::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(MapLocationHistory::class);
    }
}
