<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $sitio
 * @property string $status
 * @property string|null $type
 * @property int|null $barangay_id
 * @property int|null $zone_id
 * @property string|null $account_number
 * @property string|null $current_tag_number
 */
class Consumer extends Model
{
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'sitio',
        'status',
        'type',
        'barangay_id',
        'zone_id',
        // New identifiers
        'account_number',
        'current_tag_number',
    ];

    protected $casts = [
        'type' => 'string',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function waterMeters(): HasMany
    {
        return $this->hasMany(WaterMeter::class);
    }

    public function meterReadings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function zone(): BelongsTo
    {
        return $this->belongsTo(Zone::class);
    }
}
