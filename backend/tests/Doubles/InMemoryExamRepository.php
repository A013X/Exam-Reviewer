<?php

declare(strict_types=1);

namespace App\Tests\Doubles;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\ExamRepository;

/**
 * Second adapter for the same port. Unit tests use it so they run in
 * milliseconds without a database.
 */
final class InMemoryExamRepository implements ExamRepository
{
    /** @var array<string, Exam> */
    private array $exams = [];

    public function save(Exam $exam): void
    {
        $this->exams[$exam->id()->value] = $exam;
    }

    public function find(ExamId $id): ?Exam
    {
        return $this->exams[$id->value] ?? null;
    }

    public function all(): array
    {
        return array_reverse(array_values($this->exams));
    }
}
