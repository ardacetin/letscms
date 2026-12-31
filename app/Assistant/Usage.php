<?php

namespace App\Assistant;

use App\Support\SiteTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Aylık istek sayacı. Yalnızca sayı tutulur; kimin ne yazdığı kaydedilmez. */
class Usage
{
    /** @return array{requests: int, input_tokens: int, output_tokens: int} */
    public function month(): array
    {
        $row = $this->row()->first();

        return ['requests' => (int) $row?->requests, 'input_tokens' => (int) $row?->input_tokens, 'output_tokens' => (int) $row?->output_tokens];
    }

    /** Hak istekten önce, tek sorguda düşer; aynı anda gelen istekler sınırı aşamaz. */
    public function reserve(int $limit): void
    {
        DB::table('assistant_usage')->insertOrIgnore(['month' => $this->key()]);

        if ($this->row()->where('requests', '<', $limit)->increment('requests') === 0) {
            throw new AssistantException(AssistantException::LIMIT);
        }
    }

    public function release(): void
    {
        $this->row()->where('requests', '>', 0)->decrement('requests');
    }

    public function add(Answer $answer): void
    {
        $this->row()->incrementEach(['input_tokens' => $answer->input, 'output_tokens' => $answer->output]);
    }

    private function row(): Builder
    {
        return DB::table('assistant_usage')->where('month', $this->key());
    }

    private function key(): string
    {
        return SiteTime::now()->format('Y-m');
    }
}
