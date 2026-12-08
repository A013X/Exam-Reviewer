<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Ai;

use App\Assessment\Application\ExtractAnswers\AnswerExtractor;
use App\Assessment\Application\ExtractAnswers\ExtractionFailed;

/**
 * Used when no ANTHROPIC_API_KEY is set, so the rest of the app still works
 * and the UI can tell the teacher why the photo option is not available.
 */
final readonly class NotConfiguredAnswerExtractor implements AnswerExtractor
{
    public function extract(string $imageBytes, string $mimeType, array $questions): array
    {
        throw new ExtractionFailed('Reading answers from a photo is not configured. Set ANTHROPIC_API_KEY to enable it.');
    }
}
