<?php

declare(strict_types=1);

namespace App\Assessment\Application\Query;

use App\Assessment\Domain\Exam\ExamRepository;
use App\Assessment\Domain\Shared\NotFound;
use App\Assessment\Domain\Student\Student;
use App\Assessment\Domain\Student\StudentId;
use App\Assessment\Domain\Student\StudentRepository;
use App\Assessment\Domain\Submission\Submission;
use App\Assessment\Domain\Submission\SubmissionRepository;

final readonly class StudentQueries
{
    public function __construct(
        private StudentRepository $students,
        private ExamRepository $exams,
        private SubmissionRepository $submissions,
    ) {
    }

    /**
     * @return list<array<string, string>>
     */
    public function listStudents(): array
    {
        return array_map(static fn (Student $s): array => [
            'id' => $s->id()->value,
            'name' => $s->name(),
            'className' => $s->className(),
        ], $this->students->all());
    }

    /**
     * A student's results in every exam, plus their average.
     *
     * @return array<string, mixed>
     */
    public function studentResults(string $studentId): array
    {
        $student = $this->students->find(new StudentId($studentId)) ?? throw NotFound::student($studentId);
        $submissions = $this->submissions->byStudent($student->id());

        $results = array_map(function (Submission $s): array {
            $exam = $this->exams->find($s->examId());

            return [
                'examId' => $s->examId()->value,
                'examTitle' => $exam?->title(),
                'subject' => $exam?->subject(),
                'score' => $s->score(),
                'maxScore' => $s->maxScore(),
                'percentage' => $s->percentage(),
                'submittedAt' => $s->submittedAt()->format(\DATE_ATOM),
            ];
        }, $submissions);

        $percentages = array_column($results, 'percentage');

        return [
            'id' => $student->id()->value,
            'name' => $student->name(),
            'className' => $student->className(),
            'averagePercentage' => [] === $percentages ? null : round(array_sum($percentages) / count($percentages), 1),
            'results' => $results,
        ];
    }
}
