<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Habit extends Model
{
    protected $fillable = [
        'name',
        'position',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(Day::class);
    }

    /**
     * All logged days as ['2026-10-02' => 'clean'|'slip', ...].
     *
     * @return array<string, string>
     */
    public function statuses(): array
    {
        return $this->days()
            ->orderBy('date')
            ->get(['date', 'slipped'])
            ->mapWithKeys(fn (Day $day) => [(string) $day->date => $day->status()])
            ->all();
    }
}
