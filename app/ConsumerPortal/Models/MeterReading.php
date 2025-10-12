<?php

namespace App\ConsumerPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    protected $connection = 'consumer';

    protected $fillable = [
        'consumer_id',
        'water_meter_id',
        'reading_date',
        'volume',
        'status',
    ];

    protected $casts = [
        'reading_date' => 'date',
        'volume' => 'decimal:3',
    ];

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class);
    }

    protected static function booted(): void
    {
        // Portal-side creation guard removed to allow admin-driven mirroring even when
        // portal schema does not include tag_number. Admin layer enforces identifiers.
    }
}