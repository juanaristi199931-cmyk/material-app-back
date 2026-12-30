<?php
    namespace App\Services\Interfaces;

    interface RateApprovalServiceInterface
    {
        function approve(array $data);
        function remove(array $data, int $id);
        function history(int $id);
    }
