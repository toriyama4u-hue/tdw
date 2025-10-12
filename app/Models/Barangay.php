<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string $status
 */
class Barangay extends Model
{
    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    public function consumers(): HasMany
    {
        return $this->hasMany(Consumer::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany<\App\Models\User>
     */
    public function meterReaders()
    {
        return $this->belongsToMany(User::class, 'barangay_user')
            ->where('users.role', 'meter_reader')
            ->withPivot(['assigned_at', 'assigned_by'])
            ->withTimestamps();
    }
}
