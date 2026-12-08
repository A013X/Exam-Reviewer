<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Exam;

use App\Assessment\Domain\Shared\InvalidArgument;

/**
 * A question of an exam. It is a value object: it has no identity of its own,
 * it only makes sense inside its Exam.
 */
final readonly class Question
{
    public function __construct(
        public int $number,
        public string $prompt,
        public string $correctAnswer,
        public int $marks,
    ) {
        if ($number < 1) {
            throw new InvalidArgument('Question numbers start at 1.');
        }
        if ('' === trim($prompt)) {
            throw new InvalidArgument(sprintf('Question %d needs a prompt.', $number));
        }
        if ('' === trim($correctAnswer)) {
            throw new InvalidArgument(sprintf('Question %d needs a correct answer.', $number));
        }
        if ($marks < 1) {
            throw new InvalidArgument(sprintf('Question %d must be worth at least 1 mark.', $number));
        }
    }

    public function isCorrect(?string $answer): bool
    {
        if (null === $answer) {
            return false;
        }

        return self::normalise($answer) === self::normalise($this->correctAnswer);
    }

    /**
     * " Paris " and "paris" are the same answer. Teachers should not lose
     * marks because of capital letters or extra spaces.
     */
    private static function normalise(string $answer): string
    {
        return mb_strtolower((string) preg_replace('/\s+/', ' ', trim($answer)));
    }
}
