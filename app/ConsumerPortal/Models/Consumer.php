<?php

namespace App\ConsumerPortal\Models;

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
 * @property string|null $status
 * @property int|null $barangay_id
 * @property int|null $zone_id
 * @property string|null $account_number
 * @property string|null $current_tag_number
 * @property-read \App\ConsumerPortal\Models\Barangay|null $barangay
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\ConsumerPortal\Models\WaterMeter> $waterMeters
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\ConsumerPortal\Models\MeterReading> $meterReadings
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\ConsumerPortal\Models\Bill> $bills
 * @property-read \App\ConsumerPortal\Models\Zone|null $zone
 */
class Consumer extends Model
{
    protected $connection = 'consumer';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'sitio',
        'status',
        'barangay_id',
        'zone_id',
        // Identifiers mirrored from Admin
        'account_number',
        'current_tag_number',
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
