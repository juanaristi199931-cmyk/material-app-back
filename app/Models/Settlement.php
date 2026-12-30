<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LimitedByYard;

class Settlement extends Model
{
    use LimitedByYard;

    public $table = "settlements";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'type', 
        'consecutive',
        'third',
        'date',
        'subtotal_amount',
        'subtotal_settlement',
        'iva_percentage',
        'iva_subtotal',
        'conversion_factor',
        'royalties_weight',
        'unit_royalties',
        'royalties',
        'retentions_percentage',
        'retentions',
        'ica_retentions_percentage',
        'ica_retentions',
        'total_settle',
        'observation',
        'invoice',
        'invoice_date',
        'internal_document',
        'start_date',
        'final_date',
        'created_at',
        'updated_at'
    ];
}
