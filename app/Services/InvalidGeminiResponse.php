<?php

namespace App\Services;

use RuntimeException;

class InvalidGeminiResponse extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Gemini response did not match the expected JSON structure.');
    }
}
