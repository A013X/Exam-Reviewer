<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Ai;

use Anthropic\Client;
use App\Assessment\Application\ExtractAnswers\AnswerExtractor;

/**
 * Chooses the adapter from configuration: swapping an adapter is a one-line
 * change here, and nothing in the domain or application layer notices.
 */
final class AnswerExtractorFactory
{
    public static function create(string $apiKey): AnswerExtractor
    {
        if ('' === $apiKey) {
            return new NotConfiguredAnswerExtractor();
        }

        return new ClaudeAnswerExtractor(new Client(apiKey: $apiKey));
    }
}
