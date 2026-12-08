<?php

declare(strict_types=1);

namespace App\Assessment\Application\CreateExam;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\ExamRepository;
use App\Assessment\Domain\Exam\Question;
use Psr\Clock\ClockInterface;

/**
 * Use case: a teacher creates an exam.
 *
 * Handlers only orchestrate: build the domain objects, let them check
 * the rules, and save them. There are no business rules in here.
 */
final readonly class CreateExamHandler
{
    public function __construct(
        private ExamRepository $exams,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(CreateExam $command): ExamId
    {
        $questions = [];
        foreach (array_values($command->questions) as $index => $question) {
            $questions[] = new Question($index + 1, $question['prompt'], $question['correctAnswer'], $question['marks']);
        }

        $exam = Exam::create(ExamId::generate(), $command->title, $command->subject, $questions, $this->clock->now());
        $this->exams->save($exam);

        return $exam->id();
    }
}
