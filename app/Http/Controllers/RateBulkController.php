<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\RateBulkServiceImplement;

class RateBulkController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, RateBulkServiceImplement $service) {
        $this->request = $request;
        $this->service = $service;
    }

    function check(){
        return $this->service->check($this->request->all());
    }

    function create(){
        return $this->service->create($this->request->all());
    }
}
