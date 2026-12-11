<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'phone_number',
        'session_id',
        'status',
        'qr_code',
        'last_active_at',
    ];

    protected $casts = [
        'last_active_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke tabel Broadcast (Satu Device bisa banyak broadcast)
    public function broadcasts()
    {
        return $this->hasMany(Broadcast::class);
    }

    // Atribut helper untuk mendapatkan status yang lebih user-friendly
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'connected' => '<span class="bg-green-100 text-green-800 text-xs font-medium me-2 px-2.5 py-0.5 rounded-full">Terhubung</span>',
            'disconnected' => '<span class="bg-red-100 text-red-800 text-xs font-medium me-2 px-2.5 py-0.5 rounded-full">Terputus</span>',
            'scan_required' => '<span class="bg-yellow-100 text-yellow-800 text-xs font-medium me-2 px-2.5 py-0.5 rounded-full">Perlu Scan</span>',
            default => '<span class="bg-gray-100 text-gray-800 text-xs font-medium me-2 px-2.5 py-0.5 rounded-full">Unknown</span>',
        };
    }
}