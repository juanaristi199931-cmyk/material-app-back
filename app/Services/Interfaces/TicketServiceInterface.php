<?php
    namespace App\Services\Interfaces;
    
    interface TicketServiceInterface
    {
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
        );
        function list();
        function create(array $ticket);
        function update(array $ticket, int $id);
        function delete(int $id); 
        function get(int $id);
        function getDataByReferralNumber(string $referralNumber);
    }
?>