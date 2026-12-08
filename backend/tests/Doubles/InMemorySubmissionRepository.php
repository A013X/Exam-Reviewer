<?php

declare(strict_types=1);

namespace App\Tests\Doubles;

use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Submission\Submission;
use App\Assessment\Domain\Submission\SubmissionRepository;

final class InMemorySubmissionRepository implements SubmissionRepository
{
    /** @var list<Submission> */
    private array $submissions = [];

    public function save(Submission $submission): void
    {
        $this->submissions[] = $submission;
    }

    public function existsFor(ExamId $examId, StudentId $studentId): bool
    {
        foreach ($this->submissions as $s) {
            if ($s->examId()->equals($examId) && $s->studentId()->equals($studentId)) {
                return true;
            }
        }

        return false;
    }

    public function byExam(ExamId $examId): array
    {
        return array_values(array_filter($this->submissions, static fn (Submission $s): bool => $s->examId()->equals($examId)));
    }

    public function byStudent(StudentId $studentId): array
    {
        return array_values(array_filter($this->submissions, static fn (Submission $s): bool => $s->studentId()->equals($studentId)));
    }
}
