<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FlueReading extends Model
{
    public $table = "flue_readings";

    protected $fillable = [
        'id',
        'flue',
        'measured_at',
        'start',
        'middle',
        'end',
        'observation',
        'user',
    ];
}
