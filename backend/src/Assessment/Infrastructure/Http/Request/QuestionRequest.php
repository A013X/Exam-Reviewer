<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class QuestionRequest
{
    public function __construct(
        #[Assert\NotBlank]
        public string $prompt = '',
        #[Assert\NotBlank]
        public string $correctAnswer = '',
        #[Assert\Positive]
        public int $marks = 1,
    ) {
    }
}
