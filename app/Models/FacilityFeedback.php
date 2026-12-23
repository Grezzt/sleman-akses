<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityFeedback extends Model
{
    protected $table = 'facility_feedbacks';

    protected $fillable = [
        'uuid',
        'map_location_id',
        'user_id',
        'categories',
        'note',
        'photo_url',
        'latitude',
        'longitude',
        'status',
        'admin_id',
        'evaluation_note',
        'reviewed_at',
        'crdt_clock',
        'crdt_node_id',
    ];

    protected $casts = [
        'categories' => 'array',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'reviewed_at' => 'datetime',
        'crdt_clock' => 'integer',
    ];

    public function mapLocation(): BelongsTo
    {
        return $this->belongsTo(MapLocation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
