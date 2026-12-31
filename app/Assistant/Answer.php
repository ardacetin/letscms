<?php

namespace App\Assistant;

/** Servisin yanıtı: istenen JSON metni ve hesaba yazılan birimler. */
final readonly class Answer
{
    public function __construct(public string $json, public int $input = 0, public int $output = 0) {}
}
