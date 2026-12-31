<?php

namespace App\Assistant\Services;

use App\Assistant\Answer;
use App\Assistant\AssistantException;
use Illuminate\Http\Client\PendingRequest;

/** https://ai.google.dev/api/interactions-api?api-version=v1 */
class Gemini extends Service
{
    public function name(): string
    {
        return 'Gemini';
    }

    public static function recommended(): string
    {
        return 'gemini-3.8-flash';
    }

    protected function url(): string
    {
        return 'https://generativelanguage.googleapis.com/v1/';
    }

    public function answer(string $system, string $input, array $schema, ?string $image = null): Answer
    {
        $response = $this->call('POST', 'interactions', [
            'model' => $this->model,
            'system_instruction' => $system,
            'input' => [
                ...($image === null ? [] : [['type' => 'image', 'data' => $image, 'mime_type' => 'image/jpeg']]),
                ['type' => 'text', 'text' => $input],
            ],
            'generation_config' => ['max_output_tokens' => self::MAX_TOKENS, 'thinking_level' => 'low'],
            'response_format' => ['type' => 'text', 'mime_type' => 'application/json', 'schema' => $schema],
            'store' => false,
        ]);

        match ($response->json('status')) {
            'completed' => null,
            'incomplete' => $this->fail(AssistantException::TOO_LONG),
            'failed', 'cancelled' => $this->fail(AssistantException::REFUSED),
            default => $this->fail(AssistantException::UNREADABLE),
        };

        return new Answer(
            collect($response->json('steps'))->where('type', 'model_output')->flatMap(fn (array $step) => $step['content'] ?? [])->where('type', 'text')->implode('text', ''),
            (int) $response->json('usage.total_input_tokens'),
            (int) $response->json('usage.total_output_tokens') + (int) $response->json('usage.total_thought_tokens'),
        );
    }

    protected function authorize(PendingRequest $http): PendingRequest
    {
        return $http->withHeader('x-goog-api-key', $this->key);
    }
}
