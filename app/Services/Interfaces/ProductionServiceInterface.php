<?php
    namespace App\Services\Interfaces;
    
    interface ProductionServiceInterface
    {
        function list();
        function update(array $data, int $id);
        function delete(int $id); 
        function get(int $id);
    }
?>