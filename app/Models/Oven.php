<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Oven extends Model
{
    public $table = "ovens";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'name',
        'batterie',
        'active',
        'capacity',
        'performance',
        'starting',
        'medium',
        'finished',
        'load',
        'date',
        'time',
        'hours',
        'date_download',
        'time_download',
        'performance_ton'
    ];
}
