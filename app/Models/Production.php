<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Production extends Model
{
    public $table = "productions";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'capacity',
        'performance',
        'performance_ton',
        'yard',
        'oven',
        'starting',
        'medium',
        'finished',
        'date',
        'date_download',
        'time',
        'time_download',
        'hours',
        'finalized',
        'created_at',
        'updated_at',
    ];
}
