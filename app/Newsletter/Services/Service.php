<?php

namespace App\Newsletter\Services;

use App\Newsletter\NewsletterException;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Bülten servisi: listelerini söyler ve tek kişiyi kaydeder. */
abstract class Service
{
    public function __construct(#[\SensitiveParameter] protected readonly string $key) {}

    abstract public function name(): string;

    /** @return array<string, string> liste kimliği => adı */
    abstract public function lists(): array;

    abstract public function subscribe(string $list, string $email, string $person, string $locale, bool $confirm): void;

    abstract protected function authorize(PendingRequest $http): PendingRequest;

    protected function call(string $method, string $url, array $data = []): Response
    {
        try {
            $response = $this->authorize(Http::timeout(10)->connectTimeout(5)->withoutRedirecting()->acceptJson())
                ->send($method, $url, [$method === 'GET' ? 'query' : 'json' => $data]);
        } catch (HttpClientException) {
            throw new NewsletterException($this->name());
        }

        return $response->successful() ? $response : throw new NewsletterException($this->name(), $response->status());
    }
}
