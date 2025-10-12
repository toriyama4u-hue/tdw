<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    protected $fillable = [
        'consumer_id',
        'water_meter_id',
        'reading_id',
        'billing_month',
        // Breakdown fields
        'previous_reading',
        'present_reading',
        'usage_m3',
        'franchise_tax',
        'arrears',
        'others',
        'total_due',
        'amount_after_due_date',
        'meter_reader_date',
        // Legacy/aggregates
        'amount',
        'amount_paid',
        'status',
        'due_date',
    ];

    protected $casts = [
        'billing_month' => 'date',
        'due_date' => 'date',
        'meter_reader_date' => 'date',
        'previous_reading' => 'decimal:3',
        'present_reading' => 'decimal:3',
        'usage_m3' => 'decimal:3',
        'franchise_tax' => 'decimal:2',
        'arrears' => 'decimal:2',
        'others' => 'decimal:2',
        'total_due' => 'decimal:2',
        'amount_after_due_date' => 'decimal:2',
        'amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class);
    }

    public function reading(): BelongsTo
    {
        return $this->belongsTo(MeterReading::class, 'reading_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $bill) {
            $consumer = Consumer::find($bill->consumer_id);
            if (!$consumer || empty($consumer->account_number) || empty($consumer->current_tag_number)) {
                throw new \InvalidArgumentException('Cannot create bill: consumer is missing account_number or current_tag_number.');
            }

            $meter = WaterMeter::find($bill->water_meter_id);
            if (!$meter || empty($meter->tag_number)) {
                throw new \InvalidArgumentException('Cannot create bill: water meter is missing tag_number.');
            }

            // Ensure amount is set to total_due if not explicitly provided
            if (is_null($bill->amount) && !is_null($bill->total_due)) {
                $bill->amount = $bill->total_due;
            }
        });
    }
}
