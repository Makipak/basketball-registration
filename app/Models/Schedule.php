<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    public const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    protected $fillable = [
        'day', 'time', 'duration', 'title', 'coach',
        'court', 'category', 'intensity', 'status',
    ];

    /** Urutkan Senin -> Minggu, lalu berdasarkan jam mulai (portabel untuk MySQL & SQLite). */
    public function scopeOrdered(Builder $query): Builder
    {
        $case = 'CASE day';
        foreach (self::DAYS as $i => $day) {
            $case .= " WHEN '{$day}' THEN ".($i + 1);
        }
        $case .= ' ELSE 8 END';

        return $query->orderByRaw($case)->orderBy('time')->orderBy('id');
    }
}
