<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Submission;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Student\StudentId;

/**
 * Aggregate root: the answers a student gave in an exam, already marked.
 *
 * It references the Exam and the Student by id only. Aggregates never hold
 * other aggregates, which keeps each one small and saved on its own.
 */
final class Submission
{
    /**
     * @param array<int, string> $answers
     * @param array<int, bool>   $correctByQuestion
     */
    private function __construct(
        private readonly SubmissionId $id,
        private readonly ExamId $examId,
        private readonly StudentId $studentId,
        private readonly array $answers,
        private readonly array $correctByQuestion,
        private readonly int $score,
        private readonly int $maxScore,
        private readonly \DateTimeImmutable $submittedAt,
    ) {
    }

    /**
     * @param array<int, string> $answers answers indexed by question number
     */
    public static function markAgainst(
        SubmissionId $id,
        Exam $exam,
        StudentId $studentId,
        array $answers,
        \DateTimeImmutable $now,
    ): self {
        $result = $exam->mark($answers);

        return new self(
            $id,
            $exam->id(),
            $studentId,
            $answers,
            $result->correctByQuestion,
            $result->score,
            $result->maxScore,
            $now,
        );
    }

    /**
     * @param array<int, string> $answers
     * @param array<int, bool>   $correctByQuestion
     */
    public static function restore(
        SubmissionId $id,
        ExamId $examId,
        StudentId $studentId,
        array $answers,
        array $correctByQuestion,
        int $score,
        int $maxScore,
        \DateTimeImmutable $submittedAt,
    ): self {
        return new self($id, $examId, $studentId, $answers, $correctByQuestion, $score, $maxScore, $submittedAt);
    }

    public function percentage(): float
    {
        return 0 === $this->maxScore ? 0.0 : round($this->score * 100 / $this->maxScore, 1);
    }

    public function id(): SubmissionId
    {
        return $this->id;
    }

    public function examId(): ExamId
    {
        return $this->examId;
    }

    public function studentId(): StudentId
    {
        return $this->studentId;
    }

    /**
     * @return array<int, string>
     */
    public function answers(): array
    {
        return $this->answers;
    }

    /**
     * @return array<int, bool>
     */
    public function correctByQuestion(): array
    {
        return $this->correctByQuestion;
    }

    public function score(): int
    {
        return $this->score;
    }

    public function maxScore(): int
    {
        return $this->maxScore;
    }

    public function submittedAt(): \DateTimeImmutable
    {
        return $this->submittedAt;
    }
}
