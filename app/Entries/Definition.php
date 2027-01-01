<?php

namespace App\Entries;

use App\Enums\EntryFieldType;

/** Bir içerik türünün özel alanları, paneldeki sırasıyla. */
final class Definition
{
    /** @var list<EntryField> */
    public readonly array $fields;

    /** @param list<array<string, mixed>> $rows tür kaydının "fields" değeri */
    public function __construct(array $rows)
    {
        $fields = [];

        foreach ($rows as $index => $row) {
            $type = EntryFieldType::tryFrom((string) ($row['type'] ?? ''));

            if ($type === null || ($row['child'] ?? false)) {
                continue;
            }

            $children = [];

            // Grubun alanları, hemen ardından gelen işaretli satırlardır.
            for ($next = $index + 1; $type === EntryFieldType::Group && ($rows[$next]['child'] ?? false); $next++) {
                $childType = EntryFieldType::tryFrom((string) ($rows[$next]['type'] ?? ''));

                if ($childType?->fitsInGroup()) {
                    $children[] = new EntryField((int) ($rows[$next]['id'] ?? $next), $childType, $rows[$next]);
                }
            }

            $fields[] = new EntryField((int) ($row['id'] ?? $index), $type, $row, $children);
        }

        $this->fields = $fields;
    }

    public function first(EntryFieldType ...$types): ?EntryField
    {
        return array_find($this->fields, fn (EntryField $field) => in_array($field->type, $types, true));
    }

    /** Değeri kaydın verisinde duran alanlar. @return array<string, EntryField> */
    public function values(): array
    {
        $fields = array_filter($this->fields, fn (EntryField $field) => ! $field->type->isMedia() && $field->type !== EntryFieldType::Heading);

        return array_combine(array_map(fn (EntryField $field) => $field->name, $fields), $fields);
    }

    /** @return list<EntryField> */
    public function of(EntryFieldType ...$types): array
    {
        return array_values(array_filter($this->fields, fn (EntryField $field) => in_array($field->type, $types, true)));
    }
}
