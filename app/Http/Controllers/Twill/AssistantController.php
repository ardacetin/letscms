<?php

namespace App\Http\Controllers\Twill;

use A17\Twill\Models\Media;
use App\Assistant\Assistant;
use App\Assistant\AssistantException;
use App\Assistant\Task;
use App\Site\Site;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Düzenleyicinin yapay zekâ isteği. Yalnızca metin döndürür; hiçbir kaydı değiştirmez. */
class AssistantController
{
    /** Bir istekte işlenebilen toplam metin; daha uzun sayfayı düzenleyici parçalara böler. */
    private const MAX_TEXT = 20000;

    public function __invoke(Request $request, Assistant $assistant, Site $site): JsonResponse
    {
        abort_unless($assistant->enabled(), 404);

        $task = $request->enum('task', Task::class) ?? throw ValidationException::withMessages(['task' => __('Yapılacak işi seçin.')]);
        $locale = Rule::in($site->locales());
        $data = $request->validate([
            'locale' => ['required', $locale],
            'source' => [Rule::requiredIf($task === Task::Translate), 'nullable', $locale, 'different:locale'],
            'instruction' => [Rule::requiredIf($task->needsInstruction()), 'nullable', 'string', 'max:2000'],
            'context' => [Rule::requiredIf($task === Task::Derive), 'nullable', 'string', 'max:'.self::MAX_TEXT],
            'media' => [Rule::requiredIf($task === Task::Describe), 'nullable', 'integer'],
            'items' => ['required', 'array', 'list', 'max:40'],
            'items.*.id' => ['required', 'string', 'max:200', 'distinct'],
            'items.*.text' => [$task->startsEmpty() ? 'nullable' : 'required', 'string', 'max:'.self::MAX_TEXT],
            'items.*.html' => ['required', 'boolean'],
            'items.*.label' => ['required', 'string', 'max:200'],
            'items.*.max' => ['nullable', 'integer', 'between:1,100000'],
        ], [], [
            'locale' => __('dil'), 'source' => __('kaynak dil'), 'instruction' => __('istek'), 'context' => __('sayfa metni'),
            'media' => __('görsel'), 'items' => __('metin'), 'items.*.text' => __('metin'),
        ]);
        $items = array_map(fn (array $item) => [
            'id' => $item['id'], 'text' => (string) ($item['text'] ?? ''), 'html' => (bool) $item['html'], 'label' => $item['label'], 'max' => isset($item['max']) ? (int) $item['max'] : null,
        ], $data['items']);

        try {
            if (array_sum(array_map(fn (array $item) => mb_strlen($item['text']), $items)) > self::MAX_TEXT) {
                throw new AssistantException(AssistantException::TOO_LONG);
            }

            return response()->json(['results' => $assistant->run(
                $task, $items, $data['locale'], $task === Task::Translate ? $data['source'] : null,
                (string) ($data['instruction'] ?? ''), (string) ($data['context'] ?? ''),
                $task === Task::Describe ? Media::query()->findOrFail($data['media']) : null,
            )]);
        } catch (AssistantException $exception) {
            return response()->json(['message' => $exception->advice()], 422);
        }
    }
}
