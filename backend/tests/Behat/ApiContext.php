<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\PyStringNode;
use Behat\Gherkin\Node\TableNode;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Assert;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Steps written in the language of a teacher, run against the real HTTP
 * API and a real PostgreSQL test database.
 */
final class ApiContext implements Context
{
    private ?Response $response = null;

    /** @var array<string, string> ids by name, e.g. "Capitals" => uuid */
    private array $ids = [];

    public function __construct(
        private readonly KernelInterface $kernel,
        private readonly Connection $connection,
    ) {
    }

    #[BeforeScenario]
    public function cleanDatabase(): void
    {
        $this->connection->executeStatement('TRUNCATE submissions, students, exams');
        $this->ids = [];
    }

    #[Given('there is an exam :title in :subject with these questions:')]
    #[When('I create an exam :title in :subject with these questions:')]
    public function createExam(string $title, string $subject, TableNode $table): void
    {
        $questions = array_map(static fn (array $row): array => [
            'prompt' => $row['prompt'],
            'correctAnswer' => $row['answer'],
            'marks' => (int) $row['marks'],
        ], $table->getHash());

        $this->request('POST', '/api/exams', ['title' => $title, 'subject' => $subject, 'questions' => $questions]);
        if (Response::HTTP_CREATED === $this->response?->getStatusCode()) {
            $this->ids[$title] = $this->json()['id'];
        }
    }

    #[Given('the student :name is in class :className')]
    public function registerStudent(string $name, string $className): void
    {
        $this->request('POST', '/api/students', ['name' => $name, 'className' => $className]);
        Assert::assertSame(Response::HTTP_CREATED, $this->response?->getStatusCode());
        $this->ids[$name] = $this->json()['id'];
    }

    #[Given(':name answered :title with:')]
    #[When('I enter the answers of :name for :title:')]
    public function submitAnswers(string $name, string $title, TableNode $table): void
    {
        $answers = [];
        foreach ($table->getHash() as $row) {
            $answers[$row['question']] = $row['answer'];
        }

        $this->request('POST', sprintf('/api/exams/%s/submissions', $this->ids[$title]), [
            'studentId' => $this->ids[$name],
            'answers' => (object) $answers,
        ]);
    }

    #[When('I upload a photo of the exam :title')]
    public function uploadPhoto(string $title): void
    {
        $path = tempnam(sys_get_temp_dir(), 'exam').'.png';
        // A 1x1 PNG: the fake extractor used in tests does not look at the pixels.
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));

        $request = Request::create(sprintf('/api/exams/%s/extract-answers', $this->ids[$title]), 'POST', files: [
            'photo' => new UploadedFile($path, 'exam.png', 'image/png', test: true),
        ]);
        $this->response = $this->kernel->handle($request);
    }

    #[When('I look at the results of :title')]
    #[When('I look at the results of :title for class :className')]
    public function lookAtResults(string $title, ?string $className = null): void
    {
        $query = null === $className ? '' : '?className='.urlencode($className);
        $this->request('GET', sprintf('/api/exams/%s/results%s', $this->ids[$title], $query));
    }

    #[When('I look at the results of the student :name')]
    public function lookAtStudent(string $name): void
    {
        $this->request('GET', sprintf('/api/students/%s/results', $this->ids[$name]));
    }

    #[Then('the response status should be :status')]
    public function assertStatus(int $status): void
    {
        Assert::assertSame($status, $this->response?->getStatusCode(), (string) $this->response?->getContent());
    }

    #[Then(':name should have scored :score out of :max')]
    public function assertScore(string $name, int $score, int $max): void
    {
        $this->assertStatus(Response::HTTP_CREATED);
        Assert::assertSame($score, $this->json()['score']);
        Assert::assertSame($max, $this->json()['maxScore']);
    }

    #[Then('the error should say :message')]
    public function assertError(string $message): void
    {
        Assert::assertStringContainsString($message, $this->json()['error']);
    }

    #[Then('the class average should be :average%')]
    public function assertAverage(float $average): void
    {
        Assert::assertEquals($average, $this->json()['statistics']['averagePercentage']);
    }

    #[Then('there should be :count result(s)')]
    public function assertResultCount(int $count): void
    {
        Assert::assertCount($count, $this->json()['results']);
    }

    #[Then('the hardest question should be number :number')]
    public function assertHardestQuestion(int $number): void
    {
        Assert::assertSame($number, $this->json()['statistics']['hardestQuestion']);
    }

    #[Then('the student average should be :average%')]
    public function assertStudentAverage(float $average): void
    {
        Assert::assertEquals($average, $this->json()['averagePercentage']);
    }

    #[Then('the response should contain:')]
    public function assertJsonContains(PyStringNode $expected): void
    {
        $expectedData = json_decode($expected->getRaw(), true, flags: \JSON_THROW_ON_ERROR);
        foreach ($expectedData as $key => $value) {
            Assert::assertEquals($value, $this->json()[$key] ?? null);
        }
    }

    /**
     * @param array<string, mixed>|null $body
     */
    private function request(string $method, string $uri, ?array $body = null): void
    {
        $request = Request::create($uri, $method, server: ['CONTENT_TYPE' => 'application/json'], content: null === $body ? null : json_encode($body, \JSON_THROW_ON_ERROR));
        $this->response = $this->kernel->handle($request);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        return json_decode((string) $this->response?->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
