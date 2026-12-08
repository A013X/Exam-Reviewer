<?php

declare(strict_types=1);

namespace App\Assessment\Application\ExtractAnswers;

final readonly class ExtractAnswers
{
    public function __construct(
        public string $examId,
        public string $imageBytes,
        public string $mimeType,
    ) {
    }
}
