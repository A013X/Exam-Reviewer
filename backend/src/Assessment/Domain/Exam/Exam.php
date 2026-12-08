<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Exam;

use App\Assessment\Domain\Shared\InvalidArgument;

/**
 * Aggregate root: an exam and its questions.
 *
 * All the rules about what a valid exam is live here, so it is impossible
 * to build an Exam object in an invalid state.
 */
final class Exam
{
    /** @var array<int, Question> questions indexed by their number */
    private array $questions = [];

    /**
     * @param list<Question> $questions
     */
    private function __construct(
        private readonly ExamId $id,
        private readonly string $title,
        private readonly string $subject,
        array $questions,
        private readonly \DateTimeImmutable $createdAt,
    ) {
        if ('' === trim($title)) {
            throw new InvalidArgument('An exam needs a title.');
        }
        if ('' === trim($subject)) {
            throw new InvalidArgument('An exam needs a subject.');
        }
        if ([] === $questions) {
            throw new InvalidArgument('An exam needs at least one question.');
        }

        foreach ($questions as $question) {
            if (isset($this->questions[$question->number])) {
                throw new InvalidArgument(sprintf('Question %d appears more than once.', $question->number));
            }
            $this->questions[$question->number] = $question;
        }
        ksort($this->questions);
    }

    /**
     * @param list<Question> $questions
     */
    public static function create(ExamId $id, string $title, string $subject, array $questions, \DateTimeImmutable $now): self
    {
        return new self($id, trim($title), trim($subject), $questions, $now);
    }

    /**
     * Used by repositories to rebuild an exam that is already stored.
     *
     * @param list<Question> $questions
     */
    public static function restore(ExamId $id, string $title, string $subject, array $questions, \DateTimeImmutable $createdAt): self
    {
        return new self($id, $title, $subject, $questions, $createdAt);
    }

    /**
     * Marks a student's answers against the correct ones.
     *
     * @param array<int, string> $answers answers indexed by question number
     */
    public function mark(array $answers): MarkingResult
    {
        foreach (array_keys($answers) as $number) {
            if (!isset($this->questions[$number])) {
                throw new InvalidArgument(sprintf('Exam "%s" has no question %d.', $this->title, $number));
            }
        }

        $correct = [];
        $score = 0;
        foreach ($this->questions as $number => $question) {
            $correct[$number] = $question->isCorrect($answers[$number] ?? null);
            if ($correct[$number]) {
                $score += $question->marks;
            }
        }

        return new MarkingResult($score, $this->totalMarks(), $correct);
    }

    public function totalMarks(): int
    {
        return array_sum(array_map(static fn (Question $q): int => $q->marks, $this->questions));
    }

    public function id(): ExamId
    {
        return $this->id;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function subject(): string
    {
        return $this->subject;
    }

    /**
     * @return list<Question>
     */
    public function questions(): array
    {
        return array_values($this->questions);
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
