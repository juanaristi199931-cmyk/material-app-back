<?php
    namespace App\Services\Interfaces;

    interface OvenMapServiceInterface
    {
        function list();
        function charge(array $data);
        function discharge(array $data);
        function state(array $data);
    }
?>
