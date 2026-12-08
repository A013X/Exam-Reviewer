<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\Question;
use App\Assessment\Domain\Shared\InvalidArgument;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExamTest extends TestCase
{
    #[Test]
    public function it_adds_up_the_marks_of_all_questions(): void
    {
        self::assertSame(5, $this->capitalsExam()->totalMarks());
    }

    #[Test]
    public function it_gives_marks_only_for_correct_answers(): void
    {
        $result = $this->capitalsExam()->mark([1 => 'Paris', 2 => 'Rome', 3 => 'Lisbon']);

        self::assertSame(4, $result->score);
        self::assertSame(5, $result->maxScore);
        self::assertSame([1 => true, 2 => false, 3 => true], $result->correctByQuestion);
    }

    #[Test]
    public function it_ignores_capital_letters_and_extra_spaces(): void
    {
        $result = $this->capitalsExam()->mark([1 => '  paris ', 2 => 'MADRID', 3 => 'lisbon']);

        self::assertSame(5, $result->score);
    }

    #[Test]
    public function an_unanswered_question_is_wrong(): void
    {
        $result = $this->capitalsExam()->mark([1 => 'Paris']);

        self::assertSame(1, $result->score);
        self::assertFalse($result->correctByQuestion[2]);
    }

    #[Test]
    public function it_rejects_answers_to_questions_that_do_not_exist(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('has no question 7');

        $this->capitalsExam()->mark([7 => 'Berlin']);
    }

    #[Test]
    public function it_needs_at_least_one_question(): void
    {
        $this->expectException(InvalidArgument::class);

        Exam::create(ExamId::generate(), 'Empty', 'Geography', [], new \DateTimeImmutable());
    }

    #[Test]
    public function it_does_not_allow_two_questions_with_the_same_number(): void
    {
        $this->expectException(InvalidArgument::class);
        $this->expectExceptionMessage('Question 1 appears more than once');

        Exam::create(ExamId::generate(), 'Capitals', 'Geography', [
            new Question(1, 'Capital of France?', 'Paris', 1),
            new Question(1, 'Capital of Spain?', 'Madrid', 1),
        ], new \DateTimeImmutable());
    }

    #[Test]
    public function questions_are_kept_in_order(): void
    {
        $exam = Exam::create(ExamId::generate(), 'Capitals', 'Geography', [
            new Question(2, 'Capital of Spain?', 'Madrid', 1),
            new Question(1, 'Capital of France?', 'Paris', 1),
        ], new \DateTimeImmutable());

        self::assertSame([1, 2], array_map(static fn (Question $q): int => $q->number, $exam->questions()));
    }

    #[Test]
    public function a_question_must_be_worth_at_least_one_mark(): void
    {
        $this->expectException(InvalidArgument::class);

        new Question(1, 'Capital of France?', 'Paris', 0);
    }

    private function capitalsExam(): Exam
    {
        return Exam::create(ExamId::generate(), 'European capitals', 'Geography', [
            new Question(1, 'Capital of France?', 'Paris', 1),
            new Question(2, 'Capital of Spain?', 'Madrid', 1),
            new Question(3, 'Capital of Portugal?', 'Lisbon', 3),
        ], new \DateTimeImmutable());
    }
}
