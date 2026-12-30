<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use App\Support\RuleException;
use App\Traits\LimitedByYard;

class Rate extends Model
{
    use HasFactory, LimitedByYard;

    public const PENDING = 'P';
    public const APPROVED = 'A';
    public const REMOVED = 'R';

    public $table = "rates";
    
    protected $fillable = [
        'id',
        'movement',
        'origin_yard',
        'destiny_yard',
        'supplier',
        'customer',
        'start_date',
        'final_date',
        'material',
        'conveyor_company',
        'material_price',
        'freight_price',
        'total_price',
        'observation',
        'round_trip',
        'created_at',
        'deleted_at'
    ];

    /**
     * Las reglas están en el modelo para que cubran cualquier forma de guardar: una a una, archivo plano o carga masiva.
     * Aprobar y quitar la aprobación no pasan por aquí; lo hace RateApprovalServiceImplement.
     */
    protected static function booted(): void {
        static::creating(function (Rate $rate) {
            $rate->status = self::PENDING;
            $rate->approved_by = null;
            $rate->approved_at = null;
            $rate->created_by = Auth::id();
        });
        static::created(fn (Rate $rate) => RateHistory::record([$rate->id], RateHistory::CREATED));
        static::updating(function (Rate $rate) {
            self::stopIfApproved($rate, 'actualizó');
            $rate->status = self::PENDING;
        });
        static::updated(fn (Rate $rate) => RateHistory::record([$rate->id], RateHistory::UPDATED));
        static::deleting(function (Rate $rate) {
            self::stopIfApproved($rate, 'eliminó');
            RateHistory::record([$rate->id], RateHistory::DELETED);
        });
    }

    private static function stopIfApproved(Rate $rate, string $action): void {
        if ($rate->getOriginal('status') === self::APPROVED) {
            throw new RuleException("No se $action la tarifa", 'Está aprobada. Primero hay que quitarle la aprobación');
        }
    }
}
