<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MissedPlayAlert extends Model
{
    protected $fillable = [
        'roster_entry_id',
        'sent_at',
        'notified_users',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'notified_users' => 'array',
        ];
    }

    public function rosterEntry(): BelongsTo
    {
        return $this->belongsTo(DailyRosterEntry::class, 'roster_entry_id');
    }
}
