<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Day extends Model
{
    protected $fillable = [
        'habit_id',
        'date',
        'slipped',
    ];

    protected function casts(): array
    {
        return [
            // "date" is deliberately left as a plain 'Y-m-d' string: a date
            // cast would store '2026-10-10 00:00:00', and lookups by
            // '2026-10-10' (updateOrCreate) would then miss existing rows.
            'slipped' => 'boolean',
        ];
    }

    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }

    /**
     * "clean", "slip" — the two logged states. Unlogged days have no row
     * and are shown as "none".
     */
    public function status(): string
    {
        return $this->slipped ? 'slip' : 'clean';
    }
}
