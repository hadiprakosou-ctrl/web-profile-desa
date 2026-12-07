<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    protected $fillable = [
        'sender_name',
        'sender_contact',
        'subject',
        'message',
        'privacy_consent',
        'status',
        'handled_by',
        'ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'privacy_consent' => 'boolean',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(AdminUser::class, 'handled_by');
    }
}
