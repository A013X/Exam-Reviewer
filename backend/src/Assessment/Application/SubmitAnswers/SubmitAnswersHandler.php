<?php

declare(strict_types=1);

namespace App\Assessment\Application\SubmitAnswers;

use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\ExamRepository;
use App\Assessment\Domain\Shared\NotFound;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Student\StudentRepository;
use App\Assessment\Domain\Submission\AlreadySubmitted;
use App\Assessment\Domain\Submission\Submission;
use App\Assessment\Domain\Submission\SubmissionId;
use App\Assessment\Domain\Submission\SubmissionRepository;
use Psr\Clock\ClockInterface;

/**
 * Use case: a teacher enters a student's answers and the exam is marked.
 */
final readonly class SubmitAnswersHandler
{
    public function __construct(
        private ExamRepository $exams,
        private StudentRepository $students,
        private SubmissionRepository $submissions,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SubmitAnswers $command): Submission
    {
        $exam = $this->exams->find(new ExamId($command->examId)) ?? throw NotFound::exam($command->examId);
        $student = $this->students->find(new StudentId($command->studentId)) ?? throw NotFound::student($command->studentId);

        // A rule that needs to look at other submissions cannot live inside a
        // single Submission, so the use case checks it before creating one.
        if ($this->submissions->existsFor($exam->id(), $student->id())) {
            throw AlreadySubmitted::for($student->name(), $exam->title());
        }

        $submission = Submission::markAgainst(
            SubmissionId::generate(),
            $exam,
            $student->id(),
            $command->answers,
            $this->clock->now(),
        );
        $this->submissions->save($submission);

        return $submission;
    }
}
