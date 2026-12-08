<?php

declare(strict_types=1);

namespace App\Assessment\Application\CreateExam;

/**
 * Command: the data needed to create an exam, with no behaviour.
 */
final readonly class CreateExam
{
    /**
     * @param list<array{prompt: string, correctAnswer: string, marks: int}> $questions
     *                                                                       numbered 1, 2, 3... in the order they come
     */
    public function __construct(
        public string $title,
        public string $subject,
        public array $questions,
    ) {
    }
}
