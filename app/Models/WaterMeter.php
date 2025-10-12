<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int|null $consumer_id
 * @property string $serial_number
 * @property string|null $tag_number
 * @property \Carbon\Carbon|null $installed_at
 * @property string $status
 */
class WaterMeter extends Model
{
    protected $fillable = [
        'consumer_id',
        'serial_number',
        'tag_number',
        'installed_at',
        'status',
    ];

    protected $casts = [
        'installed_at' => 'date',
    ];

    public function consumer(): BelongsTo
    {
        return $this->belongsTo(Consumer::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(MeterReaderAssignment::class, 'water_meter_id');
    }

    public function currentAssignment(): HasOne
    {
        return $this->hasOne(MeterReaderAssignment::class, 'water_meter_id')
            ->where('active', true)
            ->whereNull('end_at');
    }

    /**
     * Scope: meters that currently have NO active assignment.
     */
    public function scopeUnassigned($query)
    {
        return $query->whereDoesntHave('assignments', function ($q) {
            $q->where('active', true)->whereNull('end_at');
        });
    }

    /**
     * Scope: meters whose consumer belongs to any of the given barangay IDs.
     * If the list is empty, return no rows (safe default).
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  array<int,int> $barangayIds
     */
    public function scopeInBarangays($query, array $barangayIds)
    {
        if (empty($barangayIds)) {
            // Safe guard: no coverage means no assignable meters
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('consumer', function ($q) use ($barangayIds) {
            $q->whereIn('barangay_id', $barangayIds);
        });
    }

    /**
     * Convenience accessor: $waterMeter->current_reader
     */
    public function getCurrentReaderAttribute()
    {
        $assignment = $this->currentAssignment()->first();
        return $assignment ? $assignment->reader : null;
    }
}
