<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Http;

use App\Assessment\Application\Query\StudentQueries;
use App\Assessment\Application\RegisterStudent\RegisterStudent;
use App\Assessment\Application\RegisterStudent\RegisterStudentHandler;
use App\Assessment\Infrastructure\Http\Request\RegisterStudentRequest;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/students')]
final class StudentController
{
    #[Route('', methods: ['GET'])]
    public function list(StudentQueries $queries): JsonResponse
    {
        return new JsonResponse($queries->listStudents());
    }

    #[Route('', methods: ['POST'])]
    public function register(#[MapRequestPayload] RegisterStudentRequest $request, RegisterStudentHandler $handler): JsonResponse
    {
        $studentId = $handler(new RegisterStudent($request->name, $request->className));

        return new JsonResponse(['id' => $studentId->value], Response::HTTP_CREATED);
    }

    #[Route('/{id}/results', requirements: ['id' => '[0-9a-fA-F-]{36}'], methods: ['GET'])]
    public function results(string $id, StudentQueries $queries): JsonResponse
    {
        return new JsonResponse($queries->studentResults($id));
    }
}
