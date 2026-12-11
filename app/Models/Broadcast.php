<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Broadcast extends Model
{
    protected $fillable = [
        'user_id',
        'device_id',
        'group_id',
        'name',
        'message',
        'attachment_path',
        'delay_seconds',
        'status',
        'total_recipients',
        'sent_count',
        'failed_count',
        'scheduled_at',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BroadcastLog::class);
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'broadcast_group');
    }

    public function contacts(): BelongsToMany
    {
        return $this->belongsToMany(Contact::class, 'broadcast_contact');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(BroadcastAttachment::class);
    }
}
