<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\Question;
use App\Assessment\Domain\Statistics\ExamStatistics;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Submission\Submission;
use App\Assessment\Domain\Submission\SubmissionId;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ExamStatisticsTest extends TestCase
{
    private Exam $exam;

    protected function setUp(): void
    {
        $this->exam = Exam::create(ExamId::generate(), 'Times tables', 'Maths', [
            new Question(1, '2 x 3', '6', 1),
            new Question(2, '7 x 8', '56', 1),
        ], new \DateTimeImmutable());
    }

    #[Test]
    public function it_has_no_averages_when_nobody_has_done_the_exam(): void
    {
        $stats = ExamStatistics::calculate($this->exam, []);

        self::assertSame(0, $stats->submissions);
        self::assertNull($stats->averagePercentage);
        self::assertNull($stats->hardestQuestion());
    }

    #[Test]
    public function it_summarises_the_results_of_the_class(): void
    {
        $stats = ExamStatistics::calculate($this->exam, [
            $this->submit(['6', '56']), // 100%
            $this->submit(['6', '54']), // 50%
            $this->submit(['6', '']),   // 50%
            $this->submit(['5', '']),   // 0%
        ]);

        self::assertSame(4, $stats->submissions);
        self::assertSame(50.0, $stats->averagePercentage);
        self::assertSame(100.0, $stats->highestPercentage);
        self::assertSame(0.0, $stats->lowestPercentage);
        self::assertSame([1 => 75.0, 2 => 25.0], $stats->correctRateByQuestion);
        self::assertSame(2, $stats->hardestQuestion());
    }

    /**
     * @param list<string> $answers
     */
    private function submit(array $answers): Submission
    {
        return Submission::markAgainst(
            SubmissionId::generate(),
            $this->exam,
            StudentId::generate(),
            [1 => $answers[0], 2 => $answers[1]],
            new \DateTimeImmutable(),
        );
    }
}
