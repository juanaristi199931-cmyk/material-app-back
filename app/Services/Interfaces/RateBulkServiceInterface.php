<?php
    namespace App\Services\Interfaces;

    interface RateBulkServiceInterface
    {
        function check(array $data);
        function create(array $data);
    }
