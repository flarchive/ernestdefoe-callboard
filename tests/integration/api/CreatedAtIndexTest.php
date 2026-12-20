<?php

namespace ErnestDefoe\Callboard\Tests\integration\api;

use ErnestDefoe\Callboard\Tests\integration\CallboardTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Newest-first readers (Estuary) page callboard_posts by (created_at, id); the
 * index is what keeps that from being a full scan and a sort.
 */
class CreatedAtIndexTest extends CallboardTestCase
{
    protected function data(): array
    {
        return ['callboard_posts' => [$this->row(1, 2), $this->row(2, 3), $this->row(3, 2)]];
    }

    #[Test]
    public function posts_are_indexed_by_created_at_then_id(): void
    {
        $schema = $this->database()->getSchemaBuilder();
        $columns = array_map(fn ($index) => $index['columns'], $schema->getIndexes('callboard_posts'));

        $this->assertContains(['created_at', 'id'], $columns);
    }

    #[Test]
    public function a_keyset_page_reads_newest_first(): void
    {
        $third = $this->database()->table('callboard_posts')->where('id', 3)->first();

        $ids = $this->database()->table('callboard_posts')
            ->where(fn ($q) => $q->where('created_at', '<', $third->created_at)->orWhere(fn ($q) => $q->where('created_at', $third->created_at)->where('id', '<', 3)))
            ->orderByDesc('created_at')->orderByDesc('id')->pluck('id')->map(fn ($id) => (int) $id)->all();

        $this->assertSame([2, 1], $ids);
    }
}
