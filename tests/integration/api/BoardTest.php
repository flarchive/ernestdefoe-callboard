<?php

namespace ErnestDefoe\Callboard\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Tests\integration\CallboardTestCase;
use PHPUnit\Framework\Attributes\Test;

/** The board's filters and sorts, and that a page of posts costs the same queries as one post. */
class BoardTest extends CallboardTestCase
{
    protected function data(): array
    {
        $now = Carbon::now();

        return [
            'callboard_posts' => [
                $this->row(1, 2, ['type' => 'specialist', 'compensation' => 'paid', 'expires_at' => $now->copy()->addDays(20)]),
                $this->row(2, 3, ['type' => 'offering', 'compensation' => 'volunteer', 'expires_at' => $now->copy()->addDays(2)]),
                $this->row(3, 3, ['type' => 'looking', 'status' => 'filled']),
                $this->row(4, 4, ['type' => 'project', 'expires_at' => $now->copy()->subDay()]),
                $this->row(5, 4, ['type' => 'project', 'status' => 'discussing']),
            ],
            'callboard_skills' => [
                ['id' => 1, 'name' => 'Python', 'slug' => 'python', 'use_count' => 2],
                ['id' => 2, 'name' => 'UI/UX', 'slug' => 'ui-ux', 'use_count' => 1],
            ],
            'callboard_post_skill' => [
                ['post_id' => 1, 'skill_id' => 1],
                ['post_id' => 5, 'skill_id' => 1],
                ['post_id' => 2, 'skill_id' => 2],
            ],
            'callboard_post_words' => [
                ['post_id' => 1, 'word' => 'backend'],
                ['post_id' => 1, 'word' => 'python'],
                ['post_id' => 2, 'word' => 'designer'],
                ['post_id' => 5, 'word' => 'python'],
            ],
        ];
    }

    #[Test]
    public function the_board_lists_active_posts_by_default_and_filters_by_state()
    {
        $this->assertEqualsCanonicalizing(['1', '2', '5'], $this->board(null, ['state' => 'active']));
        $this->assertEqualsCanonicalizing(['3', '4'], $this->board(null, ['state' => 'ended']));
        $this->assertSame(['4'], $this->board(null, ['state' => 'expired']));
        $this->assertSame(['3'], $this->board(null, ['state' => 'filled']));
        $this->assertCount(5, $this->board(null));
    }

    #[Test]
    public function the_board_filters_by_type_pay_skill_author_and_words()
    {
        $this->assertSame(['1'], $this->board(null, ['type' => 'specialist']));
        $this->assertEqualsCanonicalizing(['4', '5'], $this->board(null, ['type' => 'project']));
        $this->assertSame(['2'], $this->board(null, ['compensation' => 'volunteer']));
        $this->assertEqualsCanonicalizing(['1', '5'], $this->board(null, ['skill' => 'Python']));
        $this->assertEqualsCanonicalizing(['1', '2', '5'], $this->board(null, ['skill' => 'python,UI/UX']));
        $this->assertEqualsCanonicalizing(['2', '3'], $this->board(null, ['author' => 'member3']));
        $this->assertSame(['1'], $this->board(null, ['q' => 'back']));
        $this->assertSame(['1'], $this->board(null, ['q' => 'Pyth back']));
        $this->assertSame([], $this->board(null, ['q' => 'ackend']), 'words match from their start only');
        $this->assertSame([], $this->board(null, ['q' => '%']));
    }

    #[Test]
    public function ending_soon_puts_posts_without_an_end_last()
    {
        $this->assertSame(['2', '1', '5'], $this->board(null, ['state' => 'active'], 'ending'));
    }

    #[Test]
    public function a_page_of_posts_costs_the_same_queries_as_a_few()
    {
        $now = Carbon::now();
        // Each viewer's first request pays one-off costs (booting, loading guest permissions): count from the second.
        foreach ([null, 3, 1] as $viewer) {
            $this->board($viewer);
        }
        $few = [];
        foreach ([null, 3, 1] as $viewer) {
            $few[$viewer ?? 0] = $this->queries(fn () => $this->board($viewer));
        }

        $rows = [];
        for ($id = 10; $id < 30; $id++) {
            $rows[] = $this->row($id, 2 + $id % 4, ['discussion_id' => null]);
        }
        $this->database()->table('callboard_posts')->insert($rows);
        $this->database()->table('callboard_post_skill')->insert(array_map(fn ($id) => ['post_id' => $id, 'skill_id' => 1 + $id % 2], range(10, 29)));
        $this->database()->table('callboard_interests')->insert(['post_id' => 10, 'user_id' => 3, 'status' => 'pending', 'created_at' => $now]);

        foreach ([null, 3, 1] as $viewer) {
            $many = $this->queries(fn () => $this->board($viewer));
            $this->assertSame($few[$viewer ?? 0], $many, 'viewer '.var_export($viewer, true).": 5 posts {$few[$viewer ?? 0]} queries, 25 posts $many");
        }
    }
}
