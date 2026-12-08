<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Student;

interface StudentRepository
{
    public function save(Student $student): void;

    public function find(StudentId $id): ?Student;

    /**
     * @return list<Student> ordered by class and name
     */
    public function all(): array;
}
