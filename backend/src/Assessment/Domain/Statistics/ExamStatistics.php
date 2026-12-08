<?php

declare(strict_types=1);

namespace App\Assessment\Domain\Statistics;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Submission\Submission;

/**
 * Summary of how a group of students did in one exam.
 *
 * It is calculated in PHP from the submissions so the rules are easy to read
 * and to unit test. With thousands of students per exam this could move to a
 * SQL query without changing who uses it.
 */
final readonly class ExamStatistics
{
    /**
     * @param array<int, float> $correctRateByQuestion % of students that got each question right
     */
    private function __construct(
        public int $submissions,
        public ?float $averagePercentage,
        public ?float $highestPercentage,
        public ?float $lowestPercentage,
        public array $correctRateByQuestion,
    ) {
    }

    /**
     * @param list<Submission> $submissions
     */
    public static function calculate(Exam $exam, array $submissions): self
    {
        $correctRate = [];
        foreach ($exam->questions() as $question) {
            $correctRate[$question->number] = 0.0;
        }

        if ([] === $submissions) {
            return new self(0, null, null, null, $correctRate);
        }

        $percentages = array_map(static fn (Submission $s): float => $s->percentage(), $submissions);

        foreach (array_keys($correctRate) as $number) {
            $right = count(array_filter(
                $submissions,
                static fn (Submission $s): bool => $s->correctByQuestion()[$number] ?? false,
            ));
            $correctRate[$number] = round($right * 100 / count($submissions), 1);
        }

        return new self(
            count($submissions),
            round(array_sum($percentages) / count($percentages), 1),
            max($percentages),
            min($percentages),
            $correctRate,
        );
    }

    /**
     * The question the fewest students got right: a hint for the teacher
     * about which topic to go over again in class.
     */
    public function hardestQuestion(): ?int
    {
        if (0 === $this->submissions) {
            return null;
        }

        $rates = $this->correctRateByQuestion;
        asort($rates);

        return array_key_first($rates);
    }
}
