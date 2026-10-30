<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    protected $fillable = [
        'day', 'time', 'duration', 'title', 'coach',
        'court', 'category', 'intensity', 'status',
    ];
}
