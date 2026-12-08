<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Http;

use App\Assessment\Application\ExtractAnswers\ExtractionFailed;
use App\Assessment\Domain\Shared\DomainException;
use App\Assessment\Domain\Shared\NotFound;
use App\Assessment\Domain\Submission\AlreadySubmitted;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Translates exceptions into JSON error responses in ONE place, so
 * controllers can stay as thin as possible.
 */
final class ExceptionToJsonSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onException'];
    }

    public function onException(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();

        $response = match (true) {
            $exception instanceof NotFound => $this->error($exception->getMessage(), Response::HTTP_NOT_FOUND),
            $exception instanceof AlreadySubmitted => $this->error($exception->getMessage(), Response::HTTP_CONFLICT),
            $exception instanceof DomainException => $this->error($exception->getMessage(), Response::HTTP_UNPROCESSABLE_ENTITY),
            $exception instanceof ExtractionFailed => $this->error($exception->getMessage(), Response::HTTP_SERVICE_UNAVAILABLE),
            $exception->getPrevious() instanceof ValidationFailedException => $this->validationError($exception->getPrevious()),
            $exception instanceof HttpExceptionInterface => $this->error($exception->getMessage(), $exception->getStatusCode()),
            default => null, // unexpected errors keep Symfony's default handling (and logging)
        };

        if (null !== $response) {
            $event->setResponse($response);
        }
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['error' => $message], $status);
    }

    private function validationError(ValidationFailedException $exception): JsonResponse
    {
        $violations = [];
        foreach ($exception->getViolations() as $violation) {
            $violations[$violation->getPropertyPath()] = (string) $violation->getMessage();
        }

        return new JsonResponse(
            ['error' => 'The request is not valid.', 'violations' => $violations],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );
    }
}
