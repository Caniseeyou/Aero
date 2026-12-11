<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    protected $fillable = ['user_id', 'name', 'description', 'color'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi: 1 Grup memiliki banyak Kontak
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
