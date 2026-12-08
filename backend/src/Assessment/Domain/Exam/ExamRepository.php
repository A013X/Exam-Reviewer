<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Exam;

/**
 * Port: the domain says WHAT it needs, the infrastructure decides HOW
 * (PostgreSQL in production, an in-memory array in unit tests).
 */
interface ExamRepository
{
    public function save(Exam $exam): void;

    public function find(ExamId $id): ?Exam;

    /**
     * @return list<Exam> newest first
     */
    public function all(): array;
}
