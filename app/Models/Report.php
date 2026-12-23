<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Report extends Model
{
    protected $fillable = [
        'uuid',
        'user_id',
        'latitude',
        'longitude',
        'photo_url',
        'moderation_flags',
        'integrity_score',
        'duplicate_of_report_id',
        'crdt_clock',
        'crdt_node_id',
        'timestamp',
    ];

    protected $casts = [
        'timestamp' => 'datetime',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'moderation_flags' => 'array',
        'integrity_score' => 'integer',
        'crdt_clock' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(ReportDetail::class, 'report_id');
    }

    public function validation(): HasOne
    {
        return $this->hasOne(Validation::class, 'report_id');
    }
}
