<?php

namespace App\Modules\Exams;

use InvalidArgumentException;

final class DraftItems
{
    /** @param list<int> $existingIds */
    public static function normalize(array $items, array $existingIds): array
    {
        if (! array_is_list($items)) {
            throw new InvalidArgumentException('items');
        }
        $remaining = array_fill_keys($existingIds, true);
        foreach ($items as $index => $item) {
            foreach (['prompt', 'type'] as $field) {
                if (! is_string($item[$field] ?? null) || trim($item[$field]) === '') {
                    throw new InvalidArgumentException("items.$index.$field");
                }
            }
            if (array_key_exists('id', $item)) {
                $id = filter_var($item['id'], FILTER_VALIDATE_INT);
                if (! $id || ! isset($remaining[$id])) {
                    throw new InvalidArgumentException("items.$index.id");
                }
                $items[$index]['id'] = $id;
                unset($remaining[$id]);
            }
            $items[$index]['position'] = $index + 1;
        }
        if ($remaining !== []) {
            throw new InvalidArgumentException('items');
        }

        return $items;
    }
}
