<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LimitedByYard;

class Movement extends Model
{
    use LimitedByYard;

    public $table = "movements";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'consecutive',
        'start_date',
        'final_date',
        'created_ad',
        'updated_at'
    ];
}
