<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contact extends Model
{
    protected $fillable = [
        'user_id',
        'group_id',
        'name',
        'phone_number',
        'is_valid_wa',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: Kontak dimiliki oleh 1 Grup
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function getDisplayNameAttribute(): string
    {
        $name = trim((string) $this->name);

        return $name !== '' ? $name : '+' . $this->phone_number;
    }

    public function getInitialsAttribute(): string
    {
        $name = trim((string) $this->name);

        return $name !== '' ? strtoupper(substr($name, 0, 2)) : '#';
    }
}
