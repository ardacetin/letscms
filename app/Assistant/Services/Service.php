<?php

namespace App\Assistant\Services;

use App\Assistant\Answer;
use App\Assistant\AssistantException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Yapay zekâ servisi. İstek, site sahibinin kendi anahtarıyla doğrudan servisin
 * sabit adresine gider; metinlerin serviste saklanması istenmez.
 */
abstract class Service
{
    /** Düşünme payı dahil en uzun yanıt. */
    protected const MAX_TOKENS = 16000;

    /** Paylaşımlı sunucuda istek askıda kalmasın. */
    public const TIMEOUT = 90;

    final public function __construct(#[\SensitiveParameter] protected readonly string $key, protected readonly string $model) {}

    abstract public function name(): string;

    /**
     * @param  array<string, mixed>  $schema  yanıtın uyacağı JSON şeması
     * @param  ?string  $image  base64 JPEG
     */
    abstract public function answer(string $system, string $input, array $schema, ?string $image = null): Answer;

    /** @return list<string> hesabın kullanabildiği modeller; ücretsizdir */
    abstract public function models(): array;

    abstract protected function authorize(PendingRequest $http): PendingRequest;

    protected function call(string $method, string $url, array $data = []): Response
    {
        try {
            $response = $this->authorize(Http::timeout($method === 'GET' ? 10 : self::TIMEOUT)->connectTimeout(5)->withoutRedirecting()->acceptJson())
                ->send($method, $url, [$method === 'GET' ? 'query' : 'json' => $data]);
        } catch (HttpClientException) {
            throw new AssistantException(AssistantException::CONNECTION, $this->name());
        }

        return $response->successful() ? $response : throw AssistantException::fromStatus($this->name(), $response->status());
    }

    protected function fail(string $reason): never
    {
        throw new AssistantException($reason, $this->name());
    }
}
