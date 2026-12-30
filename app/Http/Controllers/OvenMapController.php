<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\OvenMapServiceImplement;

class OvenMapController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, OvenMapServiceImplement $service) {
        $this->request = $request;
        $this->service = $service;
    }

    function list(){
        return $this->service->list();
    }

    function charge(){
        return $this->service->charge($this->request->all());
    }

    function discharge(){
        return $this->service->discharge($this->request->all());
    }

    function state(){
        return $this->service->state($this->request->all());
    }
}
