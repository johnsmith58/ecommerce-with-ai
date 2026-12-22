<?php

namespace App\Strategies\AI;

interface ImageGenerator
{
    /** Return encoded image bytes. */
    public function generate(string $prompt): string;
}
