<?php

namespace App\ConsumerPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    protected $connection = 'consumer';

    protected $fillable = [
        'consumer_id',
        'water_meter_id',
        'billing_month',
        'amount',
        'amount_paid',
        'status',
        'due_date',
        // breakdown fields mirrored from Admin
        'previous_reading',
        'present_reading',
        'usage_m3',
        'franchise_tax',
        'arrears',
        'others',
        'total_due',
        'amount_after_due_date',
        'meter_reader_date',
    ];

    protected $casts = [
        'billing_month' => 'date',
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        // breakdown fields
        'previous_reading' => 'decimal:3',
        'present_reading' => 'decimal:3',
        'usage_m3' => 'decimal:3',
        'franchise_tax' => 'decimal:2',
        'arrears' => 'decimal:2',
        'others' => 'decimal:2',
        'total_due' => 'decimal:2',
        'amount_after_due_date' => 'decimal:2',
        'meter_reader_date' => 'date',
    ];

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    protected static function booted(): void
    {
        // Portal-side creation guard removed to allow admin-driven mirroring even when
        // portal schema does not include tag_number. Admin layer enforces identifiers.
    }
}