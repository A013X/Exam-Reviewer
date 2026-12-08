<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class SubmitAnswersRequest
{
    /**
     * @param array<int|string, string> $answers answers by question number, e.g. {"1": "Paris"}
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $studentId = '',
        #[Assert\All([new Assert\Type('string')])]
        public array $answers = [],
    ) {
    }
}
