<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Http\Request;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Shape of the JSON body. Symfony maps and validates it before the
 * controller runs (#[MapRequestPayload]); business rules stay in the domain.
 */
final readonly class CreateExamRequest
{
    /**
     * @param list<QuestionRequest> $questions
     */
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $title = '',
        #[Assert\NotBlank]
        #[Assert\Length(max: 100)]
        public string $subject = '',
        #[Assert\Count(min: 1, minMessage: 'Add at least one question.')]
        #[Assert\Valid]
        public array $questions = [],
    ) {
    }
}
