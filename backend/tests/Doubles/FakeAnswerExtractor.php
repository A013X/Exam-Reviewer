<?php

declare(strict_types=1);

namespace App\Tests\Doubles;

use App\Assessment\Application\ExtractAnswers\AnswerExtractor;

/**
 * Pretends to read a photo: every question gets the answer "A".
 * Used by Behat and Playwright so tests never call a paid external API.
 */
final class FakeAnswerExtractor implements AnswerExtractor
{
    public function extract(string $imageBytes, string $mimeType, array $questions): array
    {
        return array_map(static fn (): string => 'A', $questions);
    }
}
