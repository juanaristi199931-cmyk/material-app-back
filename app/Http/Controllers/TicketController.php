<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\TicketServiceImplement;

class TicketController extends Controller
{
    private $service;
    private $request;

    public function __construct(Request $request, TicketServiceImplement $service) { 
            $this->request = $request;
            $this->service = $service;
    }

    function fetchForTable(
        string $type,
        string $startDate,
        string $finalDate,
        int $originYard,
        int $destinyYard,
        int $supplier,
        int $customer,
        int $material,
        string $number
    ){
        return $this->service->fetchForTable(
            $type,
            $startDate,
            $finalDate,
            $originYard,
            $destinyYard,
            $supplier,
            $customer,
            $material,
            $number
        );
    }

    function list(){
        return $this->service->list();
    }

    function create(){
        return $this->service->create($this->request->all());
    }

    function update(int $id){
        return $this->service->update($this->request->all(), $id);
    }

    function delete(int $id){
        return $this->service->delete($id);
    }

    function get(int $id){
        return $this->service->get($id);
    }

    function getDataByReferralNumber(string $referralNumber){
        return $this->service->getDataByReferralNumber($referralNumber);
    }
}
