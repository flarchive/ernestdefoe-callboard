<?php

namespace ErnestDefoe\Callboard\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Tests\integration\CallboardTestCase;
use PHPUnit\Framework\Attributes\Test;

/** A deleted member takes their Callboard with them; authors are reminded once before a post ends. */
class CleanupTest extends CallboardTestCase
{
    protected function data(): array
    {
        $now = Carbon::now();

        return [
            'callboard_posts' => [
                $this->row(1, 2, ['expires_at' => $now->copy()->addDays(2), 'interest_count' => 1]),
                $this->row(2, 3, ['expires_at' => $now->copy()->addDays(20)]),
                $this->row(3, 3, ['expires_at' => $now->copy()->addDays(1), 'status' => 'closed']),
            ],
            'callboard_skills' => [['id' => 1, 'name' => 'Go', 'slug' => 'go', 'use_count' => 1]],
            'callboard_post_skill' => [['post_id' => 2, 'skill_id' => 1]],
            'callboard_interests' => [['id' => 1, 'post_id' => 1, 'user_id' => 3, 'status' => 'pending', 'created_at' => $now]],
        ];
    }

    #[Test]
    public function deleting_a_member_removes_their_posts_and_requests_and_fixes_the_counts()
    {
        [$status] = $this->call('DELETE', '/api/users/3', 1);
        $this->assertSame(204, $status);

        $this->assertSame([1], $this->database()->table('callboard_posts')->pluck('id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(0, (int) $this->database()->table('callboard_posts')->where('id', 1)->value('interest_count'));
        $this->assertSame(0, $this->database()->table('callboard_skills')->count(), 'a skill no post uses is gone');
    }

    #[Test]
    public function authors_are_reminded_once_before_an_active_post_ends()
    {
        $this->assertSame('Reminded 1 authors.', $this->runCommand(['command' => 'callboard:remind']));
        $this->assertSame([2], $this->notified('callboardExpiring'));

        $this->runCommand(['command' => 'callboard:remind']);
        $this->assertSame([2], $this->notified('callboardExpiring'), 'once per end date');
    }
}
