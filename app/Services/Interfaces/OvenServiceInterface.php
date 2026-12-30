<?php
    namespace App\Services\Interfaces;
    
    interface OvenServiceInterface
    {
        function list();
        function create(array $oven);
        function update(array $oven);
        function delete(int $id); 
        function get(int $id);
    }
?>