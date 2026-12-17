<?php

namespace Tests\Unit\Exams;

use App\Modules\Exams\DraftItems;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DraftItemsTest extends TestCase
{
    private const ITEM = ['prompt' => '¿Cuánto es dos más dos?', 'type' => 'short_answer'];

    public function test_a_header_does_not_require_items(): void
    {
        $this->assertSame([], DraftItems::normalize([], []));
    }

    public function test_positions_follow_submission_order_and_existing_ids_are_preserved(): void
    {
        $items = DraftItems::normalize([
            ['id' => 18, 'prompt' => 'Segunda editada'] + self::ITEM,
            self::ITEM,
            ['id' => 12] + self::ITEM,
        ], [12, 18]);

        $this->assertCount(3, $items);
        $this->assertSame([1, 2, 3], array_column($items, 'position'));
        $this->assertSame(18, $items[0]['id']);
        $this->assertSame('Segunda editada', $items[0]['prompt']);
        $this->assertNull($items[1]['id'] ?? null);
        $this->assertSame(12, $items[2]['id']);
    }

    public function test_existing_item_uses_the_verified_integer_id_for_persistence(): void
    {
        $items = DraftItems::normalize([['id' => '+12'] + self::ITEM], [12]);

        $this->assertSame(12, $items[0]['id']);
    }

    public static function invalidItems(): iterable
    {
        $first = ['id' => 12] + self::ITEM;
        yield 'not a list' => [[2 => self::ITEM], []];
        yield 'missing prompt' => [[['type' => 'short_answer']], []];
        yield 'blank type' => [[['type' => '  '] + self::ITEM], []];
        yield 'duplicate' => [[$first, $first], [12]];
        yield 'same identity in two formats' => [[$first, ['id' => '+12'] + self::ITEM], [12]];
        yield 'omission' => [[$first], [12, 18]];
        yield 'foreign identity' => [[$first], []];
    }

    #[DataProvider('invalidItems')]
    public function test_rejects_invalid_structure_or_identity(array $items, array $existingIds): void
    {
        $this->expectException(InvalidArgumentException::class);
        DraftItems::normalize($items, $existingIds);
    }
}
