<?php

declare(strict_types=1);

namespace App\Assessment\Application\ExtractAnswers;

/**
 * Port for "read the answers written on a photo of an exam".
 *
 * The application does not care if it is done with an LLM, an OCR library
 * or a fake for tests. Each one is an adapter in Infrastructure/Ai.
 */
interface AnswerExtractor
{
    /**
     * @param array<int, string> $questions question prompts indexed by number, to give the reader context
     *
     * @return array<int, string> the answers found, indexed by question number
     *
     * @throws ExtractionFailed
     */
    public function extract(string $imageBytes, string $mimeType, array $questions): array;
}
