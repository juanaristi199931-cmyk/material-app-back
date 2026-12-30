<?php
    namespace App\Services\Interfaces;

    interface PlantServiceInterface
    {
        function list(int $yard);
        function saveBatterie(array $data);
        function deleteBatterie(int $id);
        function createOvens(array $data);
        function saveOven(array $data);
        function deleteOven(int $id);
        function saveFlue(array $data);
        function deleteFlue(int $id);
        function saveSettings(array $data);
    }
?>
