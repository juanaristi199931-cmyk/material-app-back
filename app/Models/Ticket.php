<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LimitedByYard;

class Ticket extends Model
{
    use LimitedByYard;

    public $table = "tickets";

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'id',
        'type',
        'user',
        'origin_yard',
        'destiny_yard',
        'supplier',
        'customer',
        'material',
        'ash_percentage',
        'receipt_number',
        'referral_number',
        'date',
        'time',
        'license_plate',
        'trailer_number',
        'vehicle_type',
        'driver_document',
        'driver_name',
        'gross_weight',
        'tare_weight',
        'net_weight',
        'conveyor_company',
        'observation',
        'seals',
        'round_trip',
        'local_created_at',
        'freight_settlement',
        'material_settlement',
        'freight_settlement_iva_percentage',
        'material_settlement_iva_percentage',
        'freight_settlement_retention_percentage',
        'material_settlement_retention_percentage',
        'freight_settlement_ica_retention_percentage',
        'material_settlement_ica_retention_percentage',
        'material_settlement_royalties',
        'freight_settlement_unit_value',
        'material_settlement_unit_value',
        'freight_settlement_net_value',
        'material_settlement_net_value',
        'material_settle_receipt_weight',
        'freight_settle_receipt_weight',
        'freight_weight_settled',
        'material_weight_settled',
        'material_apply_conversion_factor',
        'material_weight_royalties',
        'freight_settlement_rate',
        'material_settlement_rate',
        'ticketmovid',
        'consecutive',
        'created_at',
        'updated_at'
    ];

    public function getCommaSeparatedSealsAttribute($value) {
        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            return '';
        }
        return implode(', ', array_filter($decoded, fn ($v) => is_scalar($v)));
    }
}
