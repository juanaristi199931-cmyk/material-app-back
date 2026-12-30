<?php
    namespace App\Services\Interfaces;

    interface OvenTemperatureServiceInterface
    {
        function list(int $yard);
        function saveOvens(array $data);
        function saveFlues(array $data);
        function deleteReading(string $type, int $id);
    }
?>
