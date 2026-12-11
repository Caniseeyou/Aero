<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BroadcastAttachment extends Model
{
    protected $fillable = [
        'broadcast_id',
        'file_path',
        'file_name',
        'mime_type',
        'file_size',
    ];

    public function broadcast(): BelongsTo
    {
        return $this->belongsTo(Broadcast::class);
    }
}
