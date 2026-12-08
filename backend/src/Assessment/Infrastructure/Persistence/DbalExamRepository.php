<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Persistence;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\ExamRepository;
use App\Assessment\Domain\Exam\Question;
use Doctrine\DBAL\Connection;

/**
 * PostgreSQL adapter for the ExamRepository port.
 *
 * Written with plain SQL through Doctrine DBAL instead of the ORM, so the
 * domain classes stay free of mapping attributes and every query is visible.
 */
final readonly class DbalExamRepository implements ExamRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(Exam $exam): void
    {
        $this->connection->executeStatement(
            <<<'SQL'
                INSERT INTO exams (id, title, subject, questions, created_at)
                VALUES (:id, :title, :subject, :questions, :createdAt)
                ON CONFLICT (id) DO UPDATE
                SET title = EXCLUDED.title, subject = EXCLUDED.subject, questions = EXCLUDED.questions
                SQL,
            [
                'id' => $exam->id()->value,
                'title' => $exam->title(),
                'subject' => $exam->subject(),
                'questions' => json_encode(array_map(static fn (Question $q): array => [
                    'number' => $q->number,
                    'prompt' => $q->prompt,
                    'correctAnswer' => $q->correctAnswer,
                    'marks' => $q->marks,
                ], $exam->questions()), \JSON_THROW_ON_ERROR),
                'createdAt' => $exam->createdAt()->format(\DATE_ATOM),
            ],
        );
    }

    public function find(ExamId $id): ?Exam
    {
        $row = $this->connection->fetchAssociative('SELECT * FROM exams WHERE id = :id', ['id' => $id->value]);

        return false === $row ? null : $this->toExam($row);
    }

    public function all(): array
    {
        $rows = $this->connection->fetchAllAssociative('SELECT * FROM exams ORDER BY created_at DESC, title');

        return array_map($this->toExam(...), $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toExam(array $row): Exam
    {
        /** @var list<array{number: int, prompt: string, correctAnswer: string, marks: int}> $questions */
        $questions = json_decode((string) $row['questions'], true, flags: \JSON_THROW_ON_ERROR);

        return Exam::restore(
            new ExamId((string) $row['id']),
            (string) $row['title'],
            (string) $row['subject'],
            array_map(static fn (array $q): Question => new Question($q['number'], $q['prompt'], $q['correctAnswer'], $q['marks']), $questions),
            new \DateTimeImmutable((string) $row['created_at']),
        );
    }
}
