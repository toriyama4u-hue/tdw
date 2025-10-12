<?php

namespace App\ConsumerPortal\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Barangay extends Model
{
    protected $connection = 'consumer';

    protected $fillable = [
        'name',
        'description',
        'status',
    ];

    public function consumers(): HasMany
    {
        return $this->hasMany(Consumer::class);
    }
}