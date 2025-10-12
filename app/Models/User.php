<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $name
 * @property string $username
 * @property string|null $email
 * @property string $password
 * @property string|null $remember_token
 * @property string|null $role
 * @property int|null $barangay_id
 * @property string|null $status
 * @property string|null $contact_number
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property \Illuminate\Support\Carbon|null $last_login_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $profile_photo_path
 * @property-read string $profile_photo_url
 * @property-read string $display_name
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Barangay> $barangays
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\MeterReaderAssignment> $meterAssignments
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'barangay_id',
        'contact_number',
        'status',
        'profile_photo_path',
        'last_login_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function isConsumer(): bool
    {
        return (string) $this->getAttribute('role') === 'consumer';
    }

    public function isMeterReader(): bool
    {
        return (string) $this->getAttribute('role') === 'meter_reader';
    }

    public function scopeMeterReaders($query)
    {
        return $query->where('role', 'meter_reader');
    }

    public function barangays(): BelongsToMany
    {
        return $this->belongsToMany(Barangay::class, 'barangay_user')
            ->withPivot(['assigned_at', 'assigned_by'])
            ->withTimestamps();
    }

    public function meterAssignments(): HasMany
    {
        return $this->hasMany(MeterReaderAssignment::class, 'reader_id');
    }

    public function assignedMeters(): BelongsToMany
    {
        return $this->belongsToMany(WaterMeter::class, 'meter_reader_assignments', 'reader_id', 'water_meter_id')
            ->withPivot(['start_at', 'end_at', 'active', 'assigned_by'])
            ->withTimestamps();
    }

    /**
     * Accessor: URL to the user's profile photo stored on the public disk.
     * Returns empty string when not set.
     */
    public function getProfilePhotoUrlAttribute(): string
    {
        $path = (string) ($this->getAttribute('profile_photo_path') ?? '');
        if ($path === '') {
            return '';
        }

        // If the file exists, serve via Storage::url; otherwise still attempt to build the URL.
        try {
            if (Storage::disk('public')->exists($path)) {
                return Storage::url($path);
            }
        } catch (\Throwable $e) {
            // no-op
        }

        return Storage::url($path);
    }

    /**
     * Accessor: display name preference: username if set, else name.
     */
    public function getDisplayNameAttribute(): string
    {
        $username = (string) ($this->getAttribute('username') ?? '');
        $name = (string) ($this->getAttribute('name') ?? '');
        return $username !== '' ? $username : $name;
    }

    /**
     * Ensure a safe default role when creating users if not explicitly provided.
     * This mitigates DB-level default of 'admin' by enforcing 'staff' at the model layer.
     */
    protected static function booted(): void
    {
        static::creating(function (self $user) {
            $role = (string) ($user->getAttribute('role') ?? '');
            if ($role === '') {
                $user->setAttribute('role', 'staff');
            }
        });
    }
}
