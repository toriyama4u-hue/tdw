<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $consumer_id
 * @property int $water_meter_id
 * @property int|null $reader_id
 * @property \Illuminate\Support\Carbon|null $reading_date
 * @property float|null $reading_value
 * @property float|null $volume
 * @property float|null $proposed_amount
 * @property float|null $approved_amount
 * @property string|null $photo_path
 * @property string|null $status
 * @property \Illuminate\Support\Carbon|null $validated_at
 * @property int|null $validated_by
 * @property string|null $rejection_reason
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 *
 * @property-read \App\Models\Consumer $consumer
 * @property-read \App\Models\WaterMeter $waterMeter
 * @property-read \App\Models\User|null $reader
 */
class MeterReading extends Model
{
    protected $fillable = [
        'consumer_id',
        'water_meter_id',
        'reader_id',
        'reading_date',
        'reading_value',
        'volume',
        'proposed_amount',
        'approved_amount',
        'captured_at',
        'latitude',
        'longitude',
        'photo_path',
        'status',
        'validated_at',
        'validated_by',
        'rejection_reason',
    ];

    protected $casts = [
        'reading_date'     => 'date',
        'captured_at'      => 'datetime',
        'validated_at'     => 'datetime',
        'reading_value'    => 'decimal:3',
        'volume'           => 'decimal:3',
        'proposed_amount'  => 'decimal:2',
        'approved_amount'  => 'decimal:2',
        'latitude'         => 'float',
        'longitude'        => 'float',
    ];

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class);
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reader_id');
    }

    protected static function booted(): void
    {
        static::creating(function (self $reading) {
            $consumer = Consumer::find($reading->consumer_id);
            if (!$consumer || empty($consumer->account_number) || empty($consumer->current_tag_number)) {
                throw new \InvalidArgumentException('Cannot create meter reading: consumer is missing account_number or current_tag_number.');
            }

            $meter = WaterMeter::find($reading->water_meter_id);
            if (!$meter || empty($meter->tag_number)) {
                throw new \InvalidArgumentException('Cannot create meter reading: water meter is missing tag_number.');
            }
        });
    }
}
