<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\QueryServiceImplement;

class QueryController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, QueryServiceImplement $service) {
        $this->request = $request;
        $this->service = $service;
    }

    function execute(){
        return $this->service->execute($this->request->all());
    }
}
