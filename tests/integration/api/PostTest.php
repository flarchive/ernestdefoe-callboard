<?php

namespace ErnestDefoe\Callboard\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Tests\integration\CallboardTestCase;
use Illuminate\Database\ConnectionInterface;
use PHPUnit\Framework\Attributes\Test;

/** Writing, editing and ending posts: who may, the limits, skills and search words. */
class PostTest extends CallboardTestCase
{
    #[Test]
    public function a_member_posts_with_skills_and_a_default_end()
    {
        [$status, $body] = $this->createPost(2, ['skills' => ['Python', ' python ', 'PostgreSQL', 'C++', 'C#'], 'compensation' => 'paid']);
        $this->assertSame(201, $status, json_encode($body));
        $post = $body['data']['attributes'];

        $this->assertSame('open', $post['state']);
        $this->assertSame('backend-developer-wanted', $post['slug']);
        $this->assertSame('paid', $post['compensation']);
        $this->assertSame('blue', $post['color'], 'a specialist note is blue unless picked');
        $this->assertEqualsWithDelta(Carbon::now()->addDays(30)->getTimestamp(), Carbon::parse($post['expiresAt'])->getTimestamp(), 60);
        $this->assertSame(['C#', 'C++', 'PostgreSQL', 'Python'], array_column($post['skills'], 'name'));

        $uses = $this->database()->table('callboard_skills')->orderBy('slug')->pluck('use_count', 'slug')->map(fn ($n) => (int) $n)->all();
        $this->assertSame(['c#' => 1, 'c++' => 1, 'postgresql' => 1, 'python' => 1], $uses);

        $words = $this->database()->table('callboard_post_words')->pluck('word')->all();
        $this->assertContains('fastapi', $words);
        $this->assertContains('c++', $words);
    }

    #[Test]
    public function guests_and_members_without_permission_cannot_post()
    {
        [$status] = $this->call('POST', '/api/callboard-posts', null, ['data' => ['type' => 'callboard-posts', 'attributes' => ['title' => 'Guest post', 'summary' => 'Not allowed', 'type' => 'looking']]]);
        $this->assertContains($status, [400, 401]);

        $this->database()->table('group_permission')->where('permission', 'ernestdefoe-callboard.post')->delete();
        [$status] = $this->createPost(3);
        $this->assertSame(403, $status);
        $this->assertSame(0, $this->database()->table('callboard_posts')->count());
    }

    #[Test]
    public function a_type_the_admin_switched_off_or_an_unknown_one_is_refused()
    {
        $this->setting('ernestdefoe-callboard.type_project', false);
        $this->assertSame(422, $this->createPost(2, ['type' => 'project'])[0]);
        $this->assertSame(422, $this->createPost(2, ['type' => 'nonsense'])[0]);
        $this->assertSame(201, $this->createPost(2, ['type' => 'looking'])[0]);
    }

    #[Test]
    public function only_the_author_or_a_moderator_edits_and_the_end_stays_within_the_limit()
    {
        [, $body] = $this->createPost(2);
        $id = $body['data']['id'];

        [$status] = $this->patchPost(3, $id, ['title' => 'Mine now']);
        $this->assertContains($status, [403, 404]);

        [$status, $body] = $this->patchPost(2, $id, ['status' => 'discussing', 'endsIn' => 365]);
        $this->assertSame(200, $status, json_encode($body));
        $this->assertSame('discussing', $body['data']['attributes']['state']);
        $this->assertEqualsWithDelta(Carbon::now()->addDays(90)->getTimestamp(), Carbon::parse($body['data']['attributes']['expiresAt'])->getTimestamp(), 60, 'capped at the 90-day maximum');

        [$status, $body] = $this->patchPost(1, $id, ['status' => 'closed']);
        $this->assertSame(200, $status, json_encode($body));
        $this->assertSame('closed', $body['data']['attributes']['state']);
    }

    #[Test]
    public function a_member_has_a_limited_number_of_active_posts()
    {
        $this->setting('ernestdefoe-callboard.max_active', 2);
        $this->assertSame(201, $this->createPost(2)[0]);
        [, $second] = $this->createPost(2);
        [$status, $body] = $this->createPost(2);
        $this->assertSame(422, $status, json_encode($body));

        // Closing one makes room; reopening it past the limit is refused.
        $id = $second['data']['id'];
        $this->assertSame(200, $this->patchPost(2, $id, ['status' => 'closed'])[0]);
        $this->assertSame(201, $this->createPost(2)[0]);
        $this->assertSame(422, $this->patchPost(2, $id, ['status' => 'open'])[0]);
    }

    #[Test]
    public function the_active_post_limit_is_counted_under_a_lock_on_the_authors_row()
    {
        $this->setting('ernestdefoe-callboard.max_active', 1);
        $db = $this->app()->getContainer()->make(ConnectionInterface::class);
        $sql = [];
        $db->listen(function ($query) use (&$sql) {
            $sql[] = strtolower($query->sql);
        });

        $this->assertSame(201, $this->createPost(2)[0]);
        $this->assertSame(422, $this->createPost(2)[0]);

        // SQLite has no row locks (a write locks the whole database); MySQL and PostgreSQL lock the row.
        if ($db->getDriverName() !== 'sqlite') {
            $locks = array_filter($sql, fn ($q) => str_contains($q, 'users') && str_contains($q, 'for update'));
            // The first create counts under the lock; the second is turned away by the quick check first.
            $this->assertCount(1, $locks, 'a create locks the author before counting');
        }
        $this->assertSame(1, $this->database()->table('callboard_posts')->count());
    }

    #[Test]
    public function a_hidden_post_is_seen_only_by_its_author_and_moderators()
    {
        [, $body] = $this->createPost(2);
        $id = $body['data']['id'];

        [$status] = $this->patchPost(2, $id, ['isHidden' => true]);
        $this->assertNotSame(200, $status, 'an author cannot hide (or unhide) their own post');

        $this->assertSame(200, $this->patchPost(1, $id, ['isHidden' => true])[0]);
        $this->assertSame([], $this->board(null));
        $this->assertSame([], $this->board(3));
        $this->assertSame([$id], $this->board(2));
        $this->assertSame([$id], $this->board(1));
    }

    #[Test]
    public function deleting_a_post_takes_its_skills_with_it_when_nothing_else_uses_them()
    {
        [, $a] = $this->createPost(2, ['skills' => ['Rust', 'WASM']]);
        $this->createPost(3, ['skills' => ['Rust']]);

        [$status] = $this->call('DELETE', '/api/callboard-posts/'.$a['data']['id'], 3);
        $this->assertContains($status, [403, 404]);
        [$status] = $this->call('DELETE', '/api/callboard-posts/'.$a['data']['id'], 2);
        $this->assertSame(204, $status);

        $this->assertSame(['rust' => 1], $this->database()->table('callboard_skills')->pluck('use_count', 'slug')->map(fn ($n) => (int) $n)->all());
        $this->assertSame(0, $this->database()->table('callboard_post_words')->where('post_id', $a['data']['id'])->count());
    }

    #[Test]
    public function words_that_the_database_counts_as_one_never_fail_a_save()
    {
        // MySQL's collation treats these as the same word; the post must save all the same.
        [$status, $body] = $this->createPost(2, ['title' => 'Resume résumé Strasse straße', 'skills' => ['résumé', 'Resume']]);
        $this->assertSame(201, $status, json_encode($body));
        $this->assertSame([$body['data']['id']], $this->board(null, ['q' => 'resum']));
    }

    #[Test]
    public function a_hidden_posts_skills_are_not_suggested()
    {
        [, $body] = $this->createPost(2, ['skills' => ['Haskell']]);
        $suggest = function (?int $as) {
            [, $skills] = $this->call('GET', '/api/callboard-skills', $as, null, ['filter' => ['q' => 'hask']]);

            return array_map(fn ($s) => $s['attributes']['name'], $skills['data']);
        };
        $this->assertSame(['Haskell'], $suggest(null));

        $this->assertSame(200, $this->patchPost(1, $body['data']['id'], ['isHidden' => true])[0]);
        $this->assertSame([], $suggest(null));
        $this->assertSame(1, $this->database()->table('callboard_post_skill')->count(), 'the hidden post keeps its skill');

        $this->assertSame(200, $this->patchPost(1, $body['data']['id'], ['isHidden' => false])[0]);
        $this->assertSame(['Haskell'], $suggest(null));
    }

    #[Test]
    public function a_discussion_that_cannot_be_started_never_costs_the_post()
    {
        $this->database()->table('group_permission')->where('permission', 'startDiscussion')->delete();
        [$status, $body] = $this->createPost(2, ['startDiscussion' => true]);
        $this->assertSame(201, $status, json_encode($body));
        $this->assertNull($body['data']['attributes']['discussion']);
        $this->assertFalse($body['data']['attributes']['canStartDiscussion']);
    }

    #[Test]
    public function the_author_can_start_the_linked_discussion()
    {
        [, $body] = $this->createPost(2, ['startDiscussion' => true]);
        $discussion = $body['data']['attributes']['discussion'];
        $this->assertNotNull($discussion, json_encode($body));
        $this->assertSame('Backend developer wanted', $this->database()->table('discussions')->where('id', $discussion['id'])->value('title'));

        [$status, $again] = $this->patchPost(2, $body['data']['id'], ['startDiscussion' => true]);
        $this->assertSame(422, $status, json_encode($again));
    }
}
