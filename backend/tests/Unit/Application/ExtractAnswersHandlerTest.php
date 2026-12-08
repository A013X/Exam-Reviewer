<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Assessment\Application\CreateExam\CreateExam;
use App\Assessment\Application\CreateExam\CreateExamHandler;
use App\Assessment\Application\ExtractAnswers\AnswerExtractor;
use App\Assessment\Application\ExtractAnswers\ExtractAnswers;
use App\Assessment\Application\ExtractAnswers\ExtractAnswersHandler;
use App\Assessment\Domain\Shared\InvalidArgument;
use App\Tests\Doubles\InMemoryExamRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class ExtractAnswersHandlerTest extends TestCase
{
    #[Test]
    public function it_returns_the_answers_found_only_for_questions_in_the_exam(): void
    {
        $exams = new InMemoryExamRepository();
        $examId = (new CreateExamHandler($exams, new MockClock()))(new CreateExam('Capitals', 'Geography', [
            ['prompt' => 'Capital of France?', 'correctAnswer' => 'Paris', 'marks' => 1],
            ['prompt' => 'Capital of Spain?', 'correctAnswer' => 'Madrid', 'marks' => 1],
        ]));

        $extractor = new class implements AnswerExtractor {
            /** @var array<int, string> */
            public array $receivedQuestions = [];

            public function extract(string $imageBytes, string $mimeType, array $questions): array
            {
                $this->receivedQuestions = $questions;

                return [2 => 'Madrid', 1 => 'Paris', 9 => 'noise'];
            }
        };

        $answers = (new ExtractAnswersHandler($exams, $extractor))(new ExtractAnswers($examId->value, 'fake-bytes', 'image/png'));

        self::assertSame([1 => 'Capital of France?', 2 => 'Capital of Spain?'], $extractor->receivedQuestions);
        self::assertSame([1 => 'Paris', 2 => 'Madrid'], $answers);
    }

    #[Test]
    public function it_only_accepts_images(): void
    {
        $exams = new InMemoryExamRepository();
        $examId = (new CreateExamHandler($exams, new MockClock()))(new CreateExam('Capitals', 'Geography', [
            ['prompt' => 'Capital of France?', 'correctAnswer' => 'Paris', 'marks' => 1],
        ]));
        $extractor = $this->createStub(AnswerExtractor::class);

        $this->expectException(InvalidArgument::class);

        (new ExtractAnswersHandler($exams, $extractor))(new ExtractAnswers($examId->value, '%PDF', 'application/pdf'));
    }
}
