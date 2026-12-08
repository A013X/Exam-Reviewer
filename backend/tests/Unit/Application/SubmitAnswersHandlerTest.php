<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application;

use App\Assessment\Application\CreateExam\CreateExam;
use App\Assessment\Application\CreateExam\CreateExamHandler;
use App\Assessment\Application\RegisterStudent\RegisterStudent;
use App\Assessment\Application\RegisterStudent\RegisterStudentHandler;
use App\Assessment\Application\SubmitAnswers\SubmitAnswers;
use App\Assessment\Application\SubmitAnswers\SubmitAnswersHandler;
use App\Assessment\Domain\Shared\NotFound;
use App\Assessment\Domain\Submission\AlreadySubmitted;
use App\Tests\Doubles\InMemoryExamRepository;
use App\Tests\Doubles\InMemoryStudentRepository;
use App\Tests\Doubles\InMemorySubmissionRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class SubmitAnswersHandlerTest extends TestCase
{
    private InMemoryExamRepository $exams;
    private InMemoryStudentRepository $students;
    private InMemorySubmissionRepository $submissions;
    private MockClock $clock;
    private SubmitAnswersHandler $handler;

    protected function setUp(): void
    {
        $this->exams = new InMemoryExamRepository();
        $this->students = new InMemoryStudentRepository();
        $this->submissions = new InMemorySubmissionRepository();
        $this->clock = new MockClock('2026-12-01 10:00:00');
        $this->handler = new SubmitAnswersHandler($this->exams, $this->students, $this->submissions, $this->clock);
    }

    #[Test]
    public function it_marks_and_saves_the_answers(): void
    {
        [$examId, $studentId] = $this->examAndStudent();

        $submission = ($this->handler)(new SubmitAnswers($examId, $studentId, [1 => 'Paris', 2 => 'Rome']));

        self::assertSame(1, $submission->score());
        self::assertSame(50.0, $submission->percentage());
        self::assertSame('2026-12-01 10:00:00', $submission->submittedAt()->format('Y-m-d H:i:s'));
        self::assertCount(1, $this->submissions->byStudent($submission->studentId()));
    }

    #[Test]
    public function a_student_cannot_be_marked_twice_for_the_same_exam(): void
    {
        [$examId, $studentId] = $this->examAndStudent();
        ($this->handler)(new SubmitAnswers($examId, $studentId, [1 => 'Paris']));

        $this->expectException(AlreadySubmitted::class);
        $this->expectExceptionMessage('Ana García already has a result for "Capitals"');

        ($this->handler)(new SubmitAnswers($examId, $studentId, [1 => 'Paris', 2 => 'Madrid']));
    }

    #[Test]
    public function it_fails_when_the_exam_does_not_exist(): void
    {
        [, $studentId] = $this->examAndStudent();

        $this->expectException(NotFound::class);

        ($this->handler)(new SubmitAnswers('0193a0a0-0000-7000-8000-000000000000', $studentId, []));
    }

    /**
     * @return array{string, string}
     */
    private function examAndStudent(): array
    {
        $examId = (new CreateExamHandler($this->exams, $this->clock))(new CreateExam('Capitals', 'Geography', [
            ['prompt' => 'Capital of France?', 'correctAnswer' => 'Paris', 'marks' => 1],
            ['prompt' => 'Capital of Spain?', 'correctAnswer' => 'Madrid', 'marks' => 1],
        ]));
        $studentId = (new RegisterStudentHandler($this->students))(new RegisterStudent('Ana García', 'Year 9A'));

        return [$examId->value, $studentId->value];
    }
}
