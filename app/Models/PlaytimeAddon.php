<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class PlaytimeAddon extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'additional_minutes', 'active', 'sort_order'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'location_playtime_addon')
            ->withPivot('additional_minutes', 'active')
            ->withTimestamps();
    }

    /**
     * Get effective minutes for a location (override or global default).
     */
    public function effectiveMinutesFor(?Location $location): int
    {
        if ($location) {
            $pivot = $this->locations()->where('location_id', $location->id)->first();
            if ($pivot && $pivot->pivot->additional_minutes !== null) {
                return $pivot->pivot->additional_minutes;
            }
        }

        return $this->additional_minutes;
    }
}
