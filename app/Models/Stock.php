<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Batterie extends Model
{
    public $table = "stocks";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'yard',
        'material',
        'quantity',        
    ];
}
