<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_DEV = 'dev';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER = 'user';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isDev(): bool
    {
        return $this->role === self::ROLE_DEV;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isAdminOrDev(): bool
    {
        return in_array($this->role, [self::ROLE_DEV, self::ROLE_ADMIN], true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_DEV => 'Developer',
            self::ROLE_ADMIN => 'Admin',
            default => 'User',
        };
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function broadcasts(): HasMany
    {
        return $this->hasMany(Broadcast::class);
    }
}
