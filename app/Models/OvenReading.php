<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OvenReading extends Model
{
    public $table = "oven_readings";

    protected $fillable = [
        'id',
        'production',
        'oven',
        'measured_at',
        'hours',
        'point',
        'temperature',
        'observation',
        'user',
    ];
}
