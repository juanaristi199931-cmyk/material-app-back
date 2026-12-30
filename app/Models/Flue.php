<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Flue extends Model
{
    public $table = "flues";

    protected $fillable = [
        'id',
        'yard',
        'type',
        'name',
        'chimney',
        'temp_min',
        'temp_max',
        'active',
    ];
}
