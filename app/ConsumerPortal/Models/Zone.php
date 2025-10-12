<?php

namespace App\ConsumerPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    protected $connection = 'consumer';

    protected $fillable = [
        'barangay_id',
        'name',
        'description',
        'status',
    ];

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function consumers(): HasMany
    {
        return $this->hasMany(Consumer::class);
    }
}