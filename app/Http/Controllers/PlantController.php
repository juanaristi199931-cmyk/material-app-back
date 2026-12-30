<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\PlantServiceImplement;

class PlantController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, PlantServiceImplement $service) {
        $this->request = $request;
        $this->service = $service;
    }

    function list(int $yard = 0){
        return $this->service->list($yard);
    }

    function saveBatterie(){
        return $this->service->saveBatterie($this->request->all());
    }

    function deleteBatterie(int $id){
        return $this->service->deleteBatterie($id);
    }

    function createOvens(){
        return $this->service->createOvens($this->request->all());
    }

    function saveOven(){
        return $this->service->saveOven($this->request->all());
    }

    function deleteOven(int $id){
        return $this->service->deleteOven($id);
    }

    function saveFlue(){
        return $this->service->saveFlue($this->request->all());
    }

    function deleteFlue(int $id){
        return $this->service->deleteFlue($id);
    }

    function saveSettings(){
        return $this->service->saveSettings($this->request->all());
    }
}
