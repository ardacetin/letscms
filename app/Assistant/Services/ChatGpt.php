<?php

namespace App\Assistant\Services;

use App\Assistant\Answer;
use App\Assistant\AssistantException;
use Illuminate\Http\Client\PendingRequest;

/** https://developers.openai.com/api/reference/resources/responses */
class ChatGpt extends Service
{
    public function name(): string
    {
        return 'ChatGPT';
    }

    public static function recommended(): string
    {
        return 'gpt-6.2-sol';
    }

    protected function url(): string
    {
        return 'https://api.openai.com/v1/';
    }

    public function answer(string $system, string $input, array $schema, ?string $image = null): Answer
    {
        $response = $this->call('POST', 'responses', [
            'model' => $this->model,
            'instructions' => $system,
            'input' => [['role' => 'user', 'content' => [
                ['type' => 'input_text', 'text' => $input],
                ...($image === null ? [] : [['type' => 'input_image', 'image_url' => 'data:image/jpeg;base64,'.$image]]),
            ]]],
            'reasoning' => ['effort' => 'low'],
            'text' => ['format' => ['type' => 'json_schema', 'name' => 'metinler', 'strict' => true, 'schema' => $schema]],
            'max_output_tokens' => self::MAX_TOKENS,
            'store' => false,
        ]);

        $content = collect($response->json('output'))->where('type', 'message')->flatMap(fn (array $message) => $message['content'] ?? []);

        if ($content->contains('type', 'refusal') || $response->json('incomplete_details.reason') === 'content_filter') {
            $this->fail(AssistantException::REFUSED);
        }

        if ($response->json('status') === 'incomplete') {
            $this->fail(AssistantException::TOO_LONG);
        }

        return new Answer(
            $content->where('type', 'output_text')->implode('text', ''),
            (int) $response->json('usage.input_tokens'), (int) $response->json('usage.output_tokens'),
        );
    }

    protected function authorize(PendingRequest $http): PendingRequest
    {
        return $http->withToken($this->key);
    }
}
