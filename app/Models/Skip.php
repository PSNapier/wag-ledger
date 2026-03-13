<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Skip extends Model
{
    use HasFactory;

    protected $fillable = [
        'roster_entry_id',
        'skip_reason_id',
        'skipped_by',
        'notes',
    ];

    public function rosterEntry(): BelongsTo
    {
        return $this->belongsTo(DailyRosterEntry::class, 'roster_entry_id');
    }

    public function skipReason(): BelongsTo
    {
        return $this->belongsTo(SkipReason::class);
    }

    public function skippedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'skipped_by');
    }
}
