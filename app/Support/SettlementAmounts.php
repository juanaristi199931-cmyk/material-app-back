<?php

namespace App\Support;

/**
 * Valores de una liquidación, calculados en el servidor con la tarifa de cada viaje.
 * Usa decimales exactos y los mismos redondeos de la pantalla: el neto de cada viaje se redondea
 * a dos decimales; los subtotales y descuentos se cortan en dos.
 */
class SettlementAmounts
{
    public static function net(string $weight, string $price): string {
        return bcadd(bcmul($weight, $price, 6), '0.005', 2);
    }

    /**
     * @param array $lines cada viaje con 'net', 'weight' y, en material, 'conversion' (si aplica factor)
     * @param array $data porcentajes escritos por el usuario
     */
    public static function totals(array $lines, array $data): array {
        $subtotal = $weight = $royaltiesWeight = '0';
        $factor = self::number($data['conversionFactor'] ?? 100, 4, 'factor de conversión');
        $factor = bccomp($factor, '0', 4) === 0 ? '100' : $factor;
        foreach ($lines as $line) {
            $subtotal = bcadd($subtotal, $line['net'], 2);
            $weight = bcadd($weight, $line['weight'], 2);
            $royaltiesWeight = bcadd($royaltiesWeight, self::royaltiesWeight($line['weight'], $line['conversion'] ?? false, $factor), 20);
        }
        $royaltiesWeight = bcadd($royaltiesWeight, '0', 2);
        $percentages = [
            'iva' => self::number($data['IVAPercentage'] ?? 0, 2, 'IVA'),
            'retention' => self::number($data['retentionPercentage'] ?? 0, 2, 'porcentaje de retención'),
            'ica' => self::number($data['ICARetentionsPercentage'] ?? 0, 2, 'ReteICA'),
            'baseRoyalties' => self::number($data['baseRoyalties'] ?? 0, 2, 'valor de regalías'),
        ];
        $amounts = [
            'ivaValue' => bcdiv(bcmul($subtotal, $percentages['iva'], 4), '100', 2),
            'retentionValue' => bcdiv(bcmul($subtotal, $percentages['retention'], 4), '100', 2),
            'icaValue' => bcdiv(bcmul($subtotal, $percentages['ica'], 4), '1000', 2),
            'royalties' => bcmul($royaltiesWeight, $percentages['baseRoyalties'], 2),
        ];
        $total = bcadd($subtotal, $amounts['ivaValue'], 2);
        foreach (['retentionValue', 'icaValue', 'royalties'] as $discount) {
            $total = bcsub($total, $amounts[$discount], 2);
        }
        if (bccomp($total, '0', 2) < 0) {
            throw new RuleException('No se guardó la liquidación', 'Los descuentos son mayores que el valor de los viajes');
        }
        return compact('subtotal', 'weight', 'royaltiesWeight', 'factor', 'total') + $percentages + $amounts;
    }

    public static function royaltiesWeight(string $weight, bool $conversion, string $factor): string {
        if (!$conversion) {
            return $weight;
        }
        // La pantalla divide con 20 decimales y redondea el último.
        return bcadd(bcdiv($weight, bcdiv($factor, '100', 6), 21), '0.000000000000000000005', 20);
    }

    /** Número positivo escrito por el usuario, con o sin separador de miles. */
    public static function number($value, int $decimals, string $name): string {
        $value = is_scalar($value) ? str_replace(',', '', trim((string) $value)) : 'x';
        $value = $value === '' ? '0' : $value;
        if (!preg_match('/^\d{1,13}(\.\d*)?$/', $value)) {
            throw new RuleException('No se guardó la liquidación', "Revise el $name");
        }
        return bcadd(rtrim($value, '.'), '0', $decimals);
    }

    /** Lo que se guarda debe ser lo que el usuario vio. Si no coincide, los datos cambiaron o fueron alterados. */
    public static function mustMatch($shown, string $calculated): void {
        if (bccomp(self::number($shown, 2, 'valor de los viajes'), $calculated, 2) !== 0) {
            throw new RuleException('No se guardó la liquidación', 'Los valores no coinciden con las tarifas aprobadas. Consulte otra vez los tiquetes');
        }
    }
}
