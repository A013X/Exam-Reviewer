<?php

declare(strict_types=1);

namespace App\Assessment\Application\ExtractAnswers;

use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\ExamRepository;
use App\Assessment\Domain\Shared\InvalidArgument;
use App\Assessment\Domain\Shared\NotFound;

/**
 * Use case: read a student's answers from a photo of their exam paper.
 *
 * It does NOT save anything. The answers are returned as a suggestion so the
 * teacher can check and correct them before submitting. An AI can misread
 * handwriting, and a wrong mark for a child is worse than a slower workflow.
 */
final readonly class ExtractAnswersHandler
{
    private const array ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    private const int MAX_BYTES = 5 * 1024 * 1024;

    public function __construct(
        private ExamRepository $exams,
        private AnswerExtractor $extractor,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function __invoke(ExtractAnswers $command): array
    {
        $exam = $this->exams->find(new ExamId($command->examId)) ?? throw NotFound::exam($command->examId);

        if (!in_array($command->mimeType, self::ALLOWED_TYPES, true)) {
            throw new InvalidArgument('The photo must be a JPEG, PNG, WebP or GIF image.');
        }
        if (strlen($command->imageBytes) > self::MAX_BYTES) {
            throw new InvalidArgument('The photo must be smaller than 5 MB.');
        }

        $questions = [];
        foreach ($exam->questions() as $question) {
            $questions[$question->number] = $question->prompt;
        }

        $answers = $this->extractor->extract($command->imageBytes, $command->mimeType, $questions);

        // Keep only answers to questions that exist, in question order.
        $answers = array_intersect_key($answers, $questions);
        ksort($answers);

        return $answers;
    }
}
