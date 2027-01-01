<?php

namespace App\Panel;

use A17\Twill\Models\Block;
use App\Settings\Sections\ContentOptions;
use App\Settings\Settings;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Editörün ekleyebileceği bloklar. Yönetici sınırsızdır; sınır sunucuda da denetlenir. */
class EditorBlocks
{
    public function __construct(private readonly Settings $settings) {}

    /** @return list<string> */
    public function allowed(): array
    {
        $all = array_keys(ContentOptions::BLOCKS);
        $user = Auth::guard('twill_users')->user();

        return $user === null || $user->isSuperAdmin() || $user->role === 'ADMIN'
            ? $all
            : array_values(array_intersect($all, $this->settings->live('icerik')['editor_blocks']));
    }

    public function rule(Request $request): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($request) {
            $names = array_unique(array_map(fn (mixed $block) => Str::after((string) ($block['type'] ?? ''), 'a17-block-'), (array) $value));

            if ($forbidden = array_diff($names, $this->allowed())) {
                // Yönetici koyduysa editör o bloğu taşıyabilir ve düzenleyebilir.
                $type = array_find(['pages', 'articles', 'entries'], fn (string $type) => $request->route(Str::singular($type)) !== null);
                $existing = Block::query()->where(['blockable_type' => $type, 'blockable_id' => $type === null ? null : $request->route(Str::singular($type))])->pluck('type')->all();

                if ($new = array_diff($forbidden, $existing)) {
                    $fail(__('Bu bloğu ekleme yetkiniz yok: :new.', ['new' => implode(', ', array_map(fn (string $name) => __(ContentOptions::BLOCKS[$name] ?? $name), $new))]));
                }
            }
        };
    }
}
