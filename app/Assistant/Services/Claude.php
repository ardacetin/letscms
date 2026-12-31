<?php

namespace App\Assistant\Services;

use App\Assistant\Answer;
use App\Assistant\AssistantException;
use Illuminate\Http\Client\PendingRequest;

/** https://platform.claude.com/docs/en/api/messages */
class Claude extends Service
{
    private const URL = 'https://api.anthropic.com/v1/';

    public function name(): string
    {
        return 'Claude';
    }

    public function answer(string $system, string $input, array $schema, ?string $image = null): Answer
    {
        $response = $this->call('POST', self::URL.'messages', [
            'model' => $this->model,
            'max_tokens' => self::MAX_TOKENS,
            'system' => $system,
            'messages' => [['role' => 'user', 'content' => [
                ...($image === null ? [] : [['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/jpeg', 'data' => $image]]]),
                ['type' => 'text', 'text' => $input],
            ]]],
            'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
        ]);

        match ($response->json('stop_reason')) {
            'refusal' => $this->fail(AssistantException::REFUSED),
            'max_tokens', 'model_context_window_exceeded' => $this->fail(AssistantException::TOO_LONG),
            'schema_enforcement_failed' => $this->fail(AssistantException::UNREADABLE),
            default => null,
        };

        // Düşünme blokları da listede durur; yalnızca metin alınır.
        return new Answer(
            collect($response->json('content'))->where('type', 'text')->implode('text', ''),
            (int) $response->json('usage.input_tokens'), (int) $response->json('usage.output_tokens'),
        );
    }

    public function models(): array
    {
        return array_column($this->call('GET', self::URL.'models', ['limit' => 100])->json('data') ?? [], 'id');
    }

    protected function authorize(PendingRequest $http): PendingRequest
    {
        return $http->withHeaders(['x-api-key' => $this->key, 'anthropic-version' => '2026-10-21']);
    }
}
