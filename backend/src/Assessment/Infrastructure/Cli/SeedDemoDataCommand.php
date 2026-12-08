<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Cli;

use App\Assessment\Application\CreateExam\CreateExam;
use App\Assessment\Application\CreateExam\CreateExamHandler;
use App\Assessment\Application\RegisterStudent\RegisterStudent;
use App\Assessment\Application\RegisterStudent\RegisterStudentHandler;
use App\Assessment\Application\SubmitAnswers\SubmitAnswers;
use App\Assessment\Application\SubmitAnswers\SubmitAnswersHandler;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Fills the database with a small, realistic data set for demos.
 * It goes through the same use cases as the API, so the data is always valid.
 */
#[AsCommand(name: 'app:seed-demo', description: 'Replace all data with a demo data set')]
final class SeedDemoDataCommand
{
    public function __construct(
        private readonly Connection $connection,
        private readonly CreateExamHandler $createExam,
        private readonly RegisterStudentHandler $registerStudent,
        private readonly SubmitAnswersHandler $submitAnswers,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $this->connection->executeStatement('TRUNCATE submissions, students, exams');

        $fractions = ($this->createExam)(new CreateExam('Fractions check-in', 'Maths', [
            ['prompt' => '1/2 + 1/4 = ?', 'correctAnswer' => '3/4', 'marks' => 1],
            ['prompt' => 'Simplify 6/8', 'correctAnswer' => '3/4', 'marks' => 1],
            ['prompt' => '2/3 of 12 = ?', 'correctAnswer' => '8', 'marks' => 2],
            ['prompt' => '3/5 as a percentage', 'correctAnswer' => '60%', 'marks' => 2],
        ]))->value;

        $vocabulary = ($this->createExam)(new CreateExam('Spanish vocabulary: food', 'Spanish', [
            ['prompt' => 'apple', 'correctAnswer' => 'manzana', 'marks' => 1],
            ['prompt' => 'bread', 'correctAnswer' => 'pan', 'marks' => 1],
            ['prompt' => 'water', 'correctAnswer' => 'agua', 'marks' => 1],
            ['prompt' => 'cheese', 'correctAnswer' => 'queso', 'marks' => 1],
        ]))->value;

        $students = [
            ['Olivia Brown', 'Year 8A', ['3/4', '3/4', '8', '60%'], ['manzana', 'pan', 'agua', 'queso']],
            ['Jack Wilson', 'Year 8A', ['3/4', '6/8', '8', '0.6'], ['manzana', 'pan', 'awa', 'queso']],
            ['Amelia Taylor', 'Year 8A', ['2/6', '3/4', '6', '60%'], ['mansana', 'pan', 'agua', '']],
            ['Harry Davies', 'Year 8B', ['3/4', '3/4', '8', '60'], ['manzana', 'pa', 'agua', 'queso']],
            ['Isla Evans', 'Year 8B', ['1/6', '3/4', '8', '60%'], ['manzana', 'pan', 'agua', 'queso']],
            ['George Thomas', 'Year 8B', ['3/4', '', '4', '35%'], ['', 'pan', '', 'keso']],
        ];

        foreach ($students as [$name, $className, $fractionAnswers, $vocabularyAnswers]) {
            $studentId = ($this->registerStudent)(new RegisterStudent($name, $className))->value;
            ($this->submitAnswers)(new SubmitAnswers($fractions, $studentId, self::numbered($fractionAnswers)));
            ($this->submitAnswers)(new SubmitAnswers($vocabulary, $studentId, self::numbered($vocabularyAnswers)));
        }

        $io->success('Demo data created: 2 exams, 6 students, 12 marked submissions.');

        return Command::SUCCESS;
    }

    /**
     * @param list<string> $answers
     *
     * @return array<int, string>
     */
    private static function numbered(array $answers): array
    {
        return array_combine(range(1, count($answers)), $answers);
    }
}
