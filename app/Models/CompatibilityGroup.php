<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompatibilityGroup extends Model
{
    use HasFactory;

    protected $fillable = ['location_id', 'name', 'display_order', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function playtimeRules(): HasMany
    {
        return $this->hasMany(PlaytimeRule::class);
    }
}
