<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Http;

use App\Assessment\Application\CreateExam\CreateExam;
use App\Assessment\Application\CreateExam\CreateExamHandler;
use App\Assessment\Application\ExtractAnswers\ExtractAnswers;
use App\Assessment\Application\ExtractAnswers\ExtractAnswersHandler;
use App\Assessment\Application\Query\ExamQueries;
use App\Assessment\Application\SubmitAnswers\SubmitAnswers;
use App\Assessment\Application\SubmitAnswers\SubmitAnswersHandler;
use App\Assessment\Domain\Shared\InvalidArgument;
use App\Assessment\Infrastructure\Http\Request\CreateExamRequest;
use App\Assessment\Infrastructure\Http\Request\QuestionRequest;
use App\Assessment\Infrastructure\Http\Request\SubmitAnswersRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Driving adapter: turns HTTP requests into use case calls and the result
 * back into JSON. It contains no business logic.
 */
#[Route('/api/exams')]
final class ExamController
{
    private const string UUID = '[0-9a-fA-F-]{36}';

    #[Route('', methods: ['GET'])]
    public function list(ExamQueries $queries): JsonResponse
    {
        return new JsonResponse($queries->listExams());
    }

    #[Route('', methods: ['POST'])]
    public function create(#[MapRequestPayload] CreateExamRequest $request, CreateExamHandler $handler): JsonResponse
    {
        $examId = $handler(new CreateExam(
            $request->title,
            $request->subject,
            array_map(static fn (QuestionRequest $q): array => [
                'prompt' => $q->prompt,
                'correctAnswer' => $q->correctAnswer,
                'marks' => $q->marks,
            ], $request->questions),
        ));

        return new JsonResponse(['id' => $examId->value], Response::HTTP_CREATED);
    }

    #[Route('/{id}', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function show(string $id, ExamQueries $queries): JsonResponse
    {
        return new JsonResponse($queries->exam($id));
    }

    #[Route('/{id}/results', requirements: ['id' => self::UUID], methods: ['GET'])]
    public function results(string $id, ExamQueries $queries, #[MapQueryParameter] ?string $className = null): JsonResponse
    {
        return new JsonResponse($queries->examResults($id, '' === $className ? null : $className));
    }

    #[Route('/{id}/submissions', requirements: ['id' => self::UUID], methods: ['POST'])]
    public function submit(string $id, #[MapRequestPayload] SubmitAnswersRequest $request, SubmitAnswersHandler $handler): JsonResponse
    {
        $answers = [];
        foreach ($request->answers as $number => $answer) {
            if (!ctype_digit((string) $number)) {
                throw new InvalidArgument(sprintf('"%s" is not a question number.', $number));
            }
            $answers[(int) $number] = $answer;
        }

        $submission = $handler(new SubmitAnswers($id, $request->studentId, $answers));

        return new JsonResponse([
            'id' => $submission->id()->value,
            'score' => $submission->score(),
            'maxScore' => $submission->maxScore(),
            'percentage' => $submission->percentage(),
            'correctByQuestion' => $submission->correctByQuestion(),
        ], Response::HTTP_CREATED);
    }

    /**
     * Upload a photo of an exam paper (multipart field "photo") and get the
     * answers read from it. Nothing is saved: the teacher reviews them first.
     */
    #[Route('/{id}/extract-answers', requirements: ['id' => self::UUID], methods: ['POST'])]
    public function extractAnswers(string $id, Request $request, ExtractAnswersHandler $handler): JsonResponse
    {
        $photo = $request->files->get('photo');
        if (null === $photo || !$photo->isValid()) {
            throw new InvalidArgument('Upload a photo of the exam in the "photo" field.');
        }

        $answers = $handler(new ExtractAnswers($id, (string) file_get_contents($photo->getPathname()), (string) $photo->getMimeType()));

        return new JsonResponse(['answers' => (object) $answers]);
    }
}
