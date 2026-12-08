<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Persistence;

use App\Assessment\Domain\Student\Student;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Student\StudentRepository;
use Doctrine\DBAL\Connection;

final readonly class DbalStudentRepository implements StudentRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(Student $student): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO students (id, name, class_name) VALUES (:id, :name, :className)
                ON CONFLICT (id) DO UPDATE SET name = EXCLUDED.name, class_name = EXCLUDED.class_name
                SQL,
            ['id' => $student->id()->value, 'name' => $student->name(), 'className' => $student->className()],
        );
    }

    public function find(StudentId $id): ?Student
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM students WHERE id = :id', ['id' => $id->value]);

        return false === $row ? null : $this->toStudent($row);
    }

    public function all(): array
    {
        $rows = $this->connection->fetchAllAssociative('SELECT * FROM students ORDER BY class_name, name');

        return array_map($this->toStudent(...), $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toStudent(array $row): Student
    {
        return Student::restore(new StudentId((string) $row['id']), (string) $row['name'], (string) $row['class_name']);
    }
}
