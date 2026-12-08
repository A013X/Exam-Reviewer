<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Submission;

use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Student\StudentId;

interface SubmissionRepository
{
    public function save(Submission $submission): void;

    public function existsFor(ExamId $examId, StudentId $studentId): bool;

    /**
     * @return list<Submission>
     */
    public function byExam(ExamId $examId): array;

    /**
     * @return list<Submission>
     */
    public function byStudent(StudentId $studentId): array;
}
