<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyRosterEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'location_id',
        'date',
        'dog_name',
        'owner_name',
        'lodging_number',
        'room_id',
        'notes',
        'csv_row_id',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function csvRow(): BelongsTo
    {
        return $this->belongsTo(CsvRow::class);
    }

    public function compatibilityGroups(): BelongsToMany
    {
        return $this->belongsToMany(CompatibilityGroup::class, 'roster_entry_compatibility')
            ->withTimestamps();
    }

    public function addons(): BelongsToMany
    {
        return $this->belongsToMany(PlaytimeAddon::class, 'roster_entry_addons')
            ->withPivot('notes')
            ->withTimestamps();
    }

    public function playSessions(): HasMany
    {
        return $this->hasMany(PlaySession::class, 'roster_entry_id');
    }

    public function skips(): HasMany
    {
        return $this->hasMany(Skip::class, 'roster_entry_id');
    }

    /**
     * Total playtime in minutes across all completed sessions.
     */
    public function totalPlaytimeMinutes(): int
    {
        return (int) $this->playSessions
            ->filter(fn (PlaySession $s) => $s->checked_out_at !== null)
            ->sum(fn (PlaySession $s) => $s->checked_in_at->diffInMinutes($s->checked_out_at));
    }

    /**
     * Required playtime in minutes based on room type rules + addons.
     */
    public function requiredPlaytimeMinutes(): int
    {
        $base = 0;

        if ($this->room && $this->room->roomType) {
            $rule = PlaytimeRule::query()
                ->where('room_type_id', $this->room->room_type_id)
                ->where(function ($q) {
                    $q->whereNull('compatibility_group_id')
                        ->orWhereIn('compatibility_group_id', $this->compatibilityGroups->pluck('id'));
                })
                ->orderByRaw('compatibility_group_id IS NULL')
                ->first();

            if ($rule) {
                $base = $rule->sessions_per_day * $rule->minutes_per_session;
            }
        }

        $addonMinutes = $this->addons->sum(function (PlaytimeAddon $addon) {
            return $addon->effectiveMinutesFor($this->location);
        });

        return $base + $addonMinutes;
    }

    public function hasActiveSession(): bool
    {
        return $this->playSessions->contains(fn (PlaySession $s) => $s->checked_out_at === null);
    }
}
