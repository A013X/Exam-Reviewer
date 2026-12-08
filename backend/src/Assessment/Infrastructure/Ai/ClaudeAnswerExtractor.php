<?php

declare(strict_types=1);

namespace App\Assessment\Infrastructure\Ai;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use App\Assessment\Application\ExtractAnswers\AnswerExtractor;
use App\Assessment\Application\ExtractAnswers\ExtractionFailed;

/**
 * Adapter that reads handwritten answers with Claude's vision capability.
 *
 * Structured outputs force the reply to follow a JSON schema, so we never
 * have to parse free text written by the model.
 */
final readonly class ClaudeAnswerExtractor implements AnswerExtractor
{
    private const string MODEL = 'claude-opus-5-5';

    public function __construct(private Client $client)
    {
    }

    public function extract(string $imageBytes, string $mimeType, array $questions): array
    {
        $questionList = implode("\n", array_map(
            static fn (int $number, string $prompt): string => sprintf('%d. %s', $number, $prompt),
            array_keys($questions),
            $questions,
        ));

        try {
            $message = $this->client->beta->messages->create(
                model: self::MODEL,
                maxTokens: 4096,
                system: 'You transcribe students\' answers from photos of exam papers for a teacher. '
                    .'Copy each answer exactly as the student wrote it, including mistakes: never correct it. '
                    .'If an answer is blank or you cannot read it, leave it out.',
                messages: [[
                    'role' => 'user',
                    'content' => [
                        [
                            'type' => 'image',
                            'source' => ['type' => 'base64', 'mediaType' => $mimeType, 'data' => base64_encode($imageBytes)],
                        ],
                        ['type' => 'text', 'text' => "The exam has these questions:\n".$questionList],
                    ],
                ]],
                outputConfig: [
                    'effort' => 'medium',
                    'format' => [
                        'type' => 'json_schema',
                        'schema' => [
                            'type' => 'object',
                            'properties' => [
                                'answers' => [
                                    'type' => 'array',
                                    'items' => [
                                        'type' => 'object',
                                        'properties' => [
                                            'questionNumber' => ['type' => 'integer'],
                                            'answer' => ['type' => 'string'],
                                        ],
                                        'required' => ['questionNumber', 'answer'],
                                        'additionalProperties' => false,
                                    ],
                                ],
                            ],
                            'required' => ['answers'],
                            'additionalProperties' => false,
                        ],
                    ],
                ],
                // If the model declines a request, the API retries it on its default fallback model.
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (APIException $e) {
            throw new ExtractionFailed('The AI service could not read the photo. Please try again or type the answers.', previous: $e);
        }

        if ('refusal' === $message->stopReason) {
            throw new ExtractionFailed('The AI service declined to read this photo. Please type the answers.');
        }

        foreach ($message->content as $block) {
            if ('text' === $block->type) {
                return self::toAnswers($block->text);
            }
        }

        throw new ExtractionFailed('The AI service returned no answers.');
    }

    /**
     * @return array<int, string>
     */
    private static function toAnswers(string $json): array
    {
        try {
            /** @var array{answers: list<array{questionNumber: int, answer: string}>} $data */
            $data = json_decode($json, true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new ExtractionFailed('The AI service returned an unexpected reply.', previous: $e);
        }

        $answers = [];
        foreach ($data['answers'] as $item) {
            $answers[$item['questionNumber']] = trim($item['answer']);
        }

        return $answers;
    }
}
