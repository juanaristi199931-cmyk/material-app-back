<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\Implementations\RateApprovalServiceImplement;

class RateApprovalController extends Controller
{
    public function __construct(private Request $request, private RateApprovalServiceImplement $service) {
    }

    function approve() {
        return $this->service->approve($this->request->all());
    }

    function remove(int $id) {
        return $this->service->remove($this->request->all(), $id);
    }

    function history(int $id) {
        return $this->service->history($id);
    }
}
