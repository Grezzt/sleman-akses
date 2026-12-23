<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityConfirmation extends Model
{
    protected $fillable = [
        'uuid',
        'map_location_id',
        'user_id',
        'status',
        'comment',
        'photo_url',
        'is_visible',
        'hidden_by',
        'hidden_at',
        'crdt_clock',
        'crdt_node_id',
    ];

    protected $casts = [
        'is_visible' => 'boolean',
        'hidden_at' => 'datetime',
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

    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }
}
