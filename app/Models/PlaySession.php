<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaySession extends Model
{
    use HasFactory;

    protected $fillable = [
        'roster_entry_id',
        'compatibility_group_id',
        'checked_in_at',
        'checked_out_at',
        'checked_in_by',
        'checked_out_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function rosterEntry(): BelongsTo
    {
        return $this->belongsTo(DailyRosterEntry::class, 'roster_entry_id');
    }

    public function compatibilityGroup(): BelongsTo
    {
        return $this->belongsTo(CompatibilityGroup::class);
    }

    public function checkedInByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    public function durationMinutes(): ?int
    {
        if (! $this->checked_out_at) {
            return null;
        }

        return (int) $this->checked_in_at->diffInMinutes($this->checked_out_at);
    }
}
