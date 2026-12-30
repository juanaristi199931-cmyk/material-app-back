<?php

namespace App\Traits;

use Carbon\Carbon;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Batterie;
use App\Models\Material;
use App\Models\Oven;
use App\Models\OvenReading;
use App\Models\Production;
use App\Models\Yard;
use App\Support\YardAccess;

/** Lo que comparten el mapa de hornos, las temperaturas, las producciones y Plantas y hornos. */
trait OvenSupport
{
    private string $timezone = 'America/Bogota';

    private function save(string $title, array $data, array $rules, callable $action) {
        try {
            $validator = Validator::make($data, $rules, [
                'required' => 'Falta un dato obligatorio.',
                'distinct' => 'Hay datos repetidos.',
                'gt' => 'Las cantidades deben ser mayores que cero.',
                'max' => 'Hay un valor demasiado grande.',
                'max.string' => 'Hay un texto demasiado largo.',
                'min' => 'Hay un valor demasiado pequeño.',
                'numeric' => 'Hay un valor que no es un número.',
                'in' => 'Hay una opción no válida.',
                'different' => 'Los tres materiales deben ser distintos.',
                'date_format' => 'Revise la fecha y la hora.',
            ]);
            $this->failIf(array_unique($validator->errors()->all()));
            $text = DB::transaction(fn () => $action($data), 3);
            return $this->message($text, null, Response::HTTP_OK);
        } catch (DomainException $e) {
            return $this->message($title, $e->getMessage(), Response::HTTP_BAD_REQUEST);
        } catch (\Throwable $e) {
            report($e);
            return $this->message($title, 'No se guardó nada. Intente de nuevo.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    private function moment(string $date, string $time, string $label): Carbon {
        $moment = Carbon::createFromFormat('Y-m-d H:i:s', "$date $time:00", $this->timezone);
        if ($moment->gt(Carbon::now($this->timezone)->addMinutes(5))) {
            throw new DomainException("La fecha de $label no puede ser futura.");
        }
        return $moment;
    }

    /** Bloquea los hornos hasta terminar, para que dos personas no registren lo mismo. */
    private function lockOvens(array $ids): array {
        $ovens = Oven::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
        if ($ovens->count() !== count($ids)) {
            throw new DomainException('Uno de los hornos ya no existe. Actualice el mapa.');
        }
        $batteries = Batterie::whereIn('id', $ovens->pluck('batterie'))->get()->keyBy('id');
        if ($batteries->pluck('yard')->diff($this->userYards())->isNotEmpty()) {
            throw new DomainException('No tiene asignado el patio de esos hornos.');
        }
        return [$ovens, $batteries];
    }

    /** Un horno puede tener producciones viejas sin cerrar: vale la de su fecha de cargue. */
    /** Datos opcionales que se toman al cargar. Las horas de fin pueden pasar de medianoche. */
    private function chargeDetailRules(): array {
        return $this->detailRules(
            ['fill1_start', 'fill1_end', 'fill2_start', 'fill2_end'],
            ['dome_temperature'],
        ) + [
            'level_height_1' => 'nullable|numeric|gt:0|max:100',
            'level_height_2' => 'nullable|numeric|gt:0|max:100',
            'observation' => 'nullable|string|max:200',
        ];
    }

    /** Datos opcionales que se toman al descargar. */
    private function dischargeDetailRules(): array {
        return $this->detailRules(
            ['quench_start', 'quench_end', 'pull_start', 'pull_end'],
            ['temperature_before_open', 'temperature_at_open', 'floor_temperature'],
        );
    }

    private function detailRules(array $times, array $temperatures): array {
        return array_fill_keys($times, 'nullable|date_format:H:i')
            + array_fill_keys($temperatures, 'nullable|numeric|gt:0|max:2000');
    }

    /** Solo los datos que llegaron, para no borrar los guardados si una pantalla no los envía. */
    private function details(array $data, array $rules): array {
        return array_intersect_key($data, $rules);
    }

    private function openCycle(Oven $oven, Collection $open): ?Production {
        return $open->firstWhere('date', $oven->date) ?? $open->first();
    }

    /** Tomas que usa cada planta. Sin horas propias vale la lista usual; una lista vacía es "sin horas fijas". */
    private function temperatureSettings(?Yard $yard): array {
        $points = $yard?->temperature_points ?? '2,5,11,24,48';
        return [
            'ovens' => (bool) $yard?->oven_temperatures,
            'flues' => (bool) $yard?->flue_temperatures,
            'points' => $points === '' ? [] : array_map('intval', explode(',', $points)),
            'alert_hours' => $yard?->temperature_alert_hours,
        ];
    }

    private function temperatureAlert(array $settings, Batterie $batterie, OvenReading $reading): bool {
        return $settings['alert_hours'] !== null && $batterie->temp_min !== null && $batterie->temp_max !== null
            && $reading->hours >= $settings['alert_hours']
            && ($reading->temperature < $batterie->temp_min || $reading->temperature > $batterie->temp_max);
    }

    private function checkMaterials(array $ids): void {
        if (Material::whereIn('id', $ids)->where('active', 1)->where('unit', 'T')->count() !== count($ids)) {
            throw new DomainException('Uno de los materiales no existe, está inactivo o no se mide en toneladas.');
        }
    }

    /** Plantas con las que puede trabajar el usuario. Un patio que no es planta no lleva hornos. */
    private function userYards(): Collection {
        return Yard::whereIn('id', app(YardAccess::class)->ids())->where('is_plant', 1)->pluck('id');
    }

    private function failIf(array $errors): void {
        if ($errors) {
            throw new DomainException(implode(' ', $errors));
        }
    }

    private function message(string $text, ?string $detail, int $status) {
        return response()->json(['message' => [['text' => $text, 'detail' => $detail]]], $status);
    }
}
