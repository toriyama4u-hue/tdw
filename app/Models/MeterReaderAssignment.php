<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReaderAssignment extends Model
{
    protected $fillable = [
        'reader_id',
        'water_meter_id',
        'start_at',
        'end_at',
        'active',
        'assigned_by',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'active' => 'boolean',
    ];

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reader_id');
    }

    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class, 'water_meter_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function scopeActive($query)
    {
        return $query->where('active', true)->whereNull('end_at');
    }

    public function isActive(): bool
    {
        return (bool) ($this->active ?? false) && $this->end_at === null;
    }
}