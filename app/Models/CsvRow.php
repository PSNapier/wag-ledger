<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CsvRow extends Model
{
    use HasFactory;

    protected $fillable = [
        'csv_import_id',
        'dog_name',
        'compatibility_text',
        'owner_name',
        'start_date',
        'end_date',
        'notes',
        'lodging_number',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function csvImport(): BelongsTo
    {
        return $this->belongsTo(CsvImport::class);
    }
}
