<?php
    namespace App\Services\Interfaces;
    
    interface VehicleTypeServiceInterface
    {
        function list(string $vehicleType, int $displayAll);
        function create(array $vehicleType);
        function update(array $vehicleType, int $id);
        function delete(int $id); 
        function get(int $id);
    }
?>