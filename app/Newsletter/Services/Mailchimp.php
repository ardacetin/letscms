<?php

namespace App\Newsletter\Services;

use App\Newsletter\NewsletterException;
use Illuminate\Http\Client\PendingRequest;

class Mailchimp extends Service
{
    /** Anahtarın sonundaki bölüm sunucu adını verir (…-us21); başka adrese istek gidemez. */
    public const KEY = '/^[0-9a-f]{32}-([a-z]{2}[0-9]{1,3})$/';

    public function name(): string
    {
        return 'Mailchimp';
    }

    public function lists(): array
    {
        return array_column($this->call('GET', $this->url('lists'), ['count' => 100, 'fields' => 'lists.id,lists.name'])->json('lists') ?? [], 'name', 'id');
    }

    public function subscribe(string $list, string $email, string $person, string $locale, bool $confirm): void
    {
        $member = $this->url('lists/'.rawurlencode($list).'/members/'.md5(mb_strtolower($email)));
        $status = $this->call('PUT', $member.'?skip_merge_validation=true', array_filter([
            'email_address' => $email,
            'status_if_new' => $confirm ? 'pending' : 'subscribed',
            'language' => $locale,
            'merge_fields' => $person === '' ? null : ['FNAME' => $person],
        ]))->json('status');

        // Daha önce ayrılmış kişi, adresi başkası yazmış olabileceği için yalnızca onay iletisiyle geri döner.
        if ($status === 'unsubscribed') {
            $this->call('PATCH', $member, ['status' => 'pending']);
        }
    }

    protected function authorize(PendingRequest $http): PendingRequest
    {
        return $http->withBasicAuth('site', $this->key);
    }

    private function url(string $path): string
    {
        if (! preg_match(self::KEY, $this->key, $match)) {
            throw new NewsletterException($this->name(), 401);
        }

        return "https://$match[1].api.mailchimp.com/3.0/$path";
    }
}
