<?php
    namespace App\Services\Interfaces;
    
    interface ProductionServiceInterface
    {
        function list();
        function create(array $production);
        function update(array $production, int $id);
        function delete(int $id); 
        function get(int $id);
    }
?>