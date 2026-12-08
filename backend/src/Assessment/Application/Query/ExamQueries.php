<?php

declare(strict_types=1);

namespace App\Assessment\Application\Query;

use App\Assessment\Domain\Exam\Exam;
use App\Assessment\Domain\Exam\ExamId;
use App\Assessment\Domain\Exam\ExamRepository;
use App\Assessment\Domain\Exam\Question;
use App\Assessment\Domain\Shared\NotFound;
use App\Assessment\Domain\Statistics\ExamStatistics;
use App\Assessment\Domain\Student\Student;
use App\Assessment\Domain\Student\StudentRepository;
use App\Assessment\Domain\Submission\Submission;
use App\Assessment\Domain\Submission\SubmissionRepository;

/**
 * Read side: turns domain objects into plain arrays for the API.
 *
 * Keeping reads apart from the write use cases (a light version of CQRS)
 * means screens can change what they show without touching business rules.
 */
final readonly class ExamQueries
{
    public function __construct(
        private ExamRepository $exams,
        private StudentRepository $students,
        private SubmissionRepository $submissions,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listExams(): array
    {
        return array_map(fn (Exam $exam): array => $this->summary($exam), $this->exams->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function exam(string $examId): array
    {
        $exam = $this->findExam($examId);

        return $this->summary($exam) + [
            'questions' => array_map(static fn (Question $q): array => [
                'number' => $q->number,
                'prompt' => $q->prompt,
                'correctAnswer' => $q->correctAnswer,
                'marks' => $q->marks,
            ], $exam->questions()),
        ];
    }

    /**
     * Statistics for an exam, optionally for one class only.
     *
     * @return array<string, mixed>
     */
    public function examResults(string $examId, ?string $className = null): array
    {
        $exam = $this->findExam($examId);
        $studentsById = $this->studentsById();

        $submissions = array_values(array_filter(
            $this->submissions->byExam($exam->id()),
            static fn (Submission $s): bool => null === $className
                || ($studentsById[$s->studentId()->value] ?? null)?->className() === $className,
        ));

        $stats = ExamStatistics::calculate($exam, $submissions);

        $results = array_map(static function (Submission $s) use ($studentsById): array {
            $student = $studentsById[$s->studentId()->value] ?? null;

            return [
                'submissionId' => $s->id()->value,
                'studentId' => $s->studentId()->value,
                'studentName' => $student?->name(),
                'className' => $student?->className(),
                'score' => $s->score(),
                'maxScore' => $s->maxScore(),
                'percentage' => $s->percentage(),
                'answers' => $s->answers(),
                'correctByQuestion' => $s->correctByQuestion(),
                'submittedAt' => $s->submittedAt()->format(\DATE_ATOM),
            ];
        }, $submissions);
        usort($results, static fn (array $a, array $b): int => $b['percentage'] <=> $a['percentage']);

        return [
            'examId' => $exam->id()->value,
            'className' => $className,
            'statistics' => [
                'submissions' => $stats->submissions,
                'averagePercentage' => $stats->averagePercentage,
                'highestPercentage' => $stats->highestPercentage,
                'lowestPercentage' => $stats->lowestPercentage,
                'correctRateByQuestion' => $stats->correctRateByQuestion,
                'hardestQuestion' => $stats->hardestQuestion(),
            ],
            'results' => $results,
        ];
    }

    private function findExam(string $examId): Exam
    {
        return $this->exams->find(new ExamId($examId)) ?? throw NotFound::exam($examId);
    }

    /**
     * @return array<string, Student>
     */
    private function studentsById(): array
    {
        $byId = [];
        foreach ($this->students->all() as $student) {
            $byId[$student->id()->value] = $student;
        }

        return $byId;
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Exam $exam): array
    {
        return [
            'id' => $exam->id()->value,
            'title' => $exam->title(),
            'subject' => $exam->subject(),
            'questionCount' => count($exam->questions()),
            'totalMarks' => $exam->totalMarks(),
            'createdAt' => $exam->createdAt()->format(\DATE_ATOM),
        ];
    }
}
