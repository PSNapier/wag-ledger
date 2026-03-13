<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlaytimeRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_type_id',
        'compatibility_group_id',
        'sessions_per_day',
        'minutes_per_session',
    ];

    public function roomType(): BelongsTo
    {
        return $this->belongsTo(RoomType::class);
    }

    public function compatibilityGroup(): BelongsTo
    {
        return $this->belongsTo(CompatibilityGroup::class);
    }
}
