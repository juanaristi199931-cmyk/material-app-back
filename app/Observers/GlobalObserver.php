<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use App\Models\Log; // Importamos el modelo Log para registrar los eventos
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class GlobalObserver
{
    private $isConsole;  

    function __construct(){            
        $this->isConsole = app()->runningInConsole();
    } 
    /**
     * Handle the "created" event for any model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function created(Model $model)
    {
        $this->logEvent('creado', $model);
    }

    /**
     * Handle the "updated" event for any model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function updated(Model $model)
    {
        $this->logEvent('actualizado', $model, $model->getOriginal(), $model->getAttributes());
    }

    /**
     * Handle the "deleted" event for any model.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @return void
     */
    public function deleted(Model $model)
    {
        $this->logEvent('eliminado', $model, $model->getOriginal());
    }

    /**
     * Función para registrar los eventos.
     *
     * @param string $evento
     * @param \Illuminate\Database\Eloquent\Model $model
     * @param array $valoresAntiguos
     * @param array $valoresNuevos
     */
    protected function logEvent(string $evento, Model $model, array $valoresAntiguos = [], array $valoresNuevos = [])
    {
        // Preparamos el mensaje para el log
        $mensaje = '';
        
        if ($evento === 'creado') {
            // Si es creado, solo guardamos los valores nuevos
            $mensaje = $this->getColumnValues($valoresNuevos);
        } elseif ($evento === 'actualizado') {
            // Si es actualizado, guardamos el valor anterior y el nuevo
            $mensaje = 'Valores antiguos: ' . $this->getColumnValues($valoresAntiguos) . ' | Valores nuevos: ' . $this->getColumnValues($valoresNuevos);
        } elseif ($evento === 'eliminado') {
            // Si es eliminado, guardamos los valores antiguos
            $mensaje = 'Valores eliminados: ' . $this->getColumnValues($valoresAntiguos);
        }

        $userId = Auth::id();

        if ($this->isConsole) {
            $rootUser = User::select('id')->where('document_number', 'admin')->first();
            $userId = $rootUser->id;
        }

        // Guardar en la tabla de logs
        Log::create([
            'user_id' => $userId, // ID del usuario autenticado
            'model_name' => get_class($model), // Guardamos el nombre del modelo
            'action' => $evento, // Acción realizada (create, update, delete)
            'message' => "Registro {$evento} para el modelo {$model->getTable()} con ID: {$model->id}. {$mensaje}",
            'old_data' => json_encode($valoresAntiguos), // Datos anteriores
            'new_data' => json_encode($valoresNuevos), // Datos nuevos
        ]);
    }

    /**
     * Obtener los valores de las columnas de un array de datos.
     *
     * @param array $valores
     * @return string
     */
    protected function getColumnValues(array $valores)
    {
        $valoresColumnas = [];

        foreach ($valores as $columna => $valor) {
            $valoresColumnas[] = "{$columna}: {$valor}";
        }

        return implode(' | ', $valoresColumnas);
    }
}

