<?php

namespace App\Forms;

use Illuminate\Support\Arr;

/** "Yalnızca şu durumda göster" kuralı. Aynı kuralı tarayıcıda resources/js/tools/form.js uygular; son söz sunucunundur. */
class Condition
{
    public const RULES = ['esit' => 'şu yanıtlardan biriyse', 'degil' => 'şu yanıtlardan biri değilse', 'dolu' => 'yanıtlandıysa', 'bos' => 'yanıtlanmadıysa'];

    /**
     * Gizli kalan satırların adları. Gizli sorunun yanıtı yok sayılır, gizli adımın bütün satırları gizlidir.
     *
     * @param  list<array<string, mixed>>  $rows  Form::rows() çıktısı
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    public static function hidden(array $rows, array $values): array
    {
        $hidden = [];

        foreach ($rows as $row) {
            $given = $row['when'] === null || in_array($row['when']['field'], $hidden, true) ? [] : self::given($values[$row['when']['field']] ?? null);

            if (in_array($row['page'], $hidden, true) || ($row['when'] !== null && ! self::met($row['when'], $given))) {
                $hidden[] = $row['name'];
            }
        }

        return $hidden;
    }

    private static function met(array $when, array $given): bool
    {
        return match ($when['rule']) {
            'dolu' => $given !== [],
            'bos' => $given === [],
            'degil' => array_intersect($given, $when['values']) === [],
            default => array_intersect($given, $when['values']) !== [],
        };
    }

    /** @return list<string> */
    private static function given(mixed $value): array
    {
        $texts = array_map(fn (mixed $item) => is_scalar($item) ? trim((string) $item) : (is_object($item) ? 'dosya' : ''), Arr::flatten(Arr::wrap($value)));

        return array_values(array_filter($texts, fn (string $text) => $text !== ''));
    }
}
