<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\OvenTemperatureServiceImplement;

class OvenTemperatureController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, OvenTemperatureServiceImplement $service) {
        $this->request = $request;
        $this->service = $service;
    }

    function list(int $yard = 0){
        return $this->service->list($yard);
    }

    function saveOvens(){
        return $this->service->saveOvens($this->request->all());
    }

    function saveFlues(){
        return $this->service->saveFlues($this->request->all());
    }

    function deleteReading(string $type, int $id){
        return $this->service->deleteReading($type, $id);
    }
}
