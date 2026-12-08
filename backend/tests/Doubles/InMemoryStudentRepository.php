<?php

declare(strict_types=1);

namespace App\Tests\Doubles;

use App\Assessment\Domain\Student\Student;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Student\StudentRepository;

final class InMemoryStudentRepository implements StudentRepository
{
    /** @var array<string, Student> */
    private array $students = [];

    public function save(Student $student): void
    {
        $this->students[$student->id()->value] = $student;
    }

    public function find(StudentId $id): ?Student
    {
        return $this->students[$id->value] ?? null;
    }

    public function all(): array
    {
        return array_values($this->students);
    }
}
