<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Persistence;

use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Submission\Submission;
use App\Assessment\Domain\Submission\SubmissionId;
use App\Assessment\Domain\Submission\SubmissionRepository;
use Doctrine\DBAL\Connection;

final readonly class DbalSubmissionRepository implements SubmissionRepository
{
    public function __construct(private Connection $connection)
    {
    }

    public function save(Submission $submission): void
    {
        $this->connection->insert('submissions', [
            'id' => $submission->id()->value,
            'exam_id' => $submission->examId()->value,
            'student_id' => $submission->studentId()->value,
            // JSON objects keep the question numbers as keys: {"1": "Paris"}
            'answers' => json_encode((object) $submission->answers(), \JSON_THROW_ON_ERROR),
            'correct_by_question' => json_encode((object) $submission->correctByQuestion(), \JSON_THROW_ON_ERROR),
            'score' => $submission->score(),
            'max_score' => $submission->maxScore(),
            'submitted_at' => $submission->submittedAt()->format(\DATE_ATOM),
        ]);
    }

    public function existsFor(ExamId $examId, StudentId $studentId): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT EXISTS (SELECT 1 FROM submissions WHERE exam_id = :examId AND student_id = :studentId)',
            ['examId' => $examId->value, 'studentId' => $studentId->value],
        );
    }

    public function byExam(ExamId $examId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM submissions WHERE exam_id = :examId ORDER BY submitted_at',
            ['examId' => $examId->value],
        );

        return array_map($this->toSubmission(...), $rows);
    }

    public function byStudent(StudentId $studentId): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM submissions WHERE student_id = :studentId ORDER BY submitted_at',
            ['studentId' => $studentId->value],
        );

        return array_map($this->toSubmission(...), $rows);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function toSubmission(array $row): Submission
    {
        return Submission::restore(
            new SubmissionId((string) $row['id']),
            new ExamId((string) $row['exam_id']),
            new StudentId((string) $row['student_id']),
            self::intKeys(json_decode((string) $row['answers'], true, flags: \JSON_THROW_ON_ERROR)),
            self::intKeys(json_decode((string) $row['correct_by_question'], true, flags: \JSON_THROW_ON_ERROR)),
            (int) $row['score'],
            (int) $row['max_score'],
            new \DateTimeImmutable((string) $row['submitted_at']),
        );
    }

    /**
     * @template T
     *
     * @param array<array-key, T> $values
     *
     * @return array<int, T>
     */
    private static function intKeys(array $values): array
    {
        $result = [];
        foreach ($values as $key => $value) {
            $result[(int) $key] = $value;
        }
        ksort($result);

        return $result;
    }
}
