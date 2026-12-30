<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/** Una regla del negocio no se cumple. Lleva el mensaje que ve el usuario. */
class RuleException extends \RuntimeException
{
    public function __construct(private string $title, private string $detail) {
        parent::__construct("$title. $detail");
    }

    public function toResponse() {
        return response()->json(['message' => [['text' => $this->title, 'detail' => $this->detail]]], Response::HTTP_BAD_REQUEST);
    }
}
