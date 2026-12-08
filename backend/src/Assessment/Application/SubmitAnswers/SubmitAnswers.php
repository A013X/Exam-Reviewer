<?php

declare(strict_types=1);

namespace App\Assessment\Application\SubmitAnswers;

final readonly class SubmitAnswers
{
    /**
     * @param array<int, string> $answers answers indexed by question number
     */
    public function __construct(
        public string $examId,
        public string $studentId,
        public array $answers,
    ) {
    }
}
