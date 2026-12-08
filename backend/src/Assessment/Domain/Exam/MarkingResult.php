<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Exam;

final readonly class MarkingResult
{
    /**
     * @param array<int, bool> $correctByQuestion
     */
    public function __construct(
        public int $score,
        public int $maxScore,
        public array $correctByQuestion,
    ) {
    }
}
