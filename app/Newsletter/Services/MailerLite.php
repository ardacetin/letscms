<?php

namespace App\Newsletter\Services;

use Illuminate\Http\Client\PendingRequest;

/** Onay iletisi (double opt-in) MailerLite hesabının kendi ayarıdır; istekle değiştirilemez. */
class MailerLite extends Service
{
    private const URL = 'https://connect.mailerlite.com/api/';

    public function name(): string
    {
        return 'MailerLite';
    }

    public function lists(): array
    {
        return array_column($this->call('GET', self::URL.'groups', ['limit' => 100])->json('data') ?? [], 'name', 'id');
    }

    public function subscribe(string $list, string $email, string $person, string $locale, bool $confirm): void
    {
        $this->call('POST', self::URL.'subscribers', array_filter([
            'email' => $email,
            'fields' => $person === '' ? null : ['name' => $person],
            'groups' => $list === '' ? null : [$list],
        ]));
    }

    protected function authorize(PendingRequest $http): PendingRequest
    {
        return $http->withToken($this->key);
    }
}
