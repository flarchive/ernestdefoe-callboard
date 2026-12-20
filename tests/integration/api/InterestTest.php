<?php

namespace ErnestDefoe\Callboard\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Tests\integration\CallboardTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * "I'm interested": one request per member, the author answers, the counts follow,
 * and the note never reaches anyone but the author, the member and moderators.
 */
class InterestTest extends CallboardTestCase
{
    protected function data(): array
    {
        return [
            'callboard_posts' => [
                $this->row(1, 2, ['expires_at' => Carbon::now()->addDays(10)]),
                $this->row(2, 2, ['status' => 'closed']),
            ],
            'callboard_skills' => [['id' => 1, 'name' => 'Python', 'slug' => 'python', 'use_count' => 1]],
            'callboard_post_skill' => [['post_id' => 1, 'skill_id' => 1]],
        ];
    }

    /** @return list<array<string, mixed>> the requests on post 1 as the viewer gets them */
    private function listed(?int $as): array
    {
        [$status, $body] = $this->call('GET', '/api/callboard-interests', $as, null, ['filter' => ['post' => '1']]);
        $this->assertSame(200, $status, json_encode($body));

        return $body['data'];
    }

    #[Test]
    public function a_member_says_they_are_interested_once_and_the_author_is_told()
    {
        [$status, $body] = $this->request_(3, '1', ['message' => 'I build APIs for a living.', 'skill' => 'Python']);
        $this->assertSame(201, $status, json_encode($body));
        $this->assertSame('pending', $body['data']['attributes']['status']);
        $this->assertSame('Python', $body['data']['attributes']['skill']);
        $this->assertSame([2], $this->notified('callboardInterest'));
        $this->assertSame(1, (int) $this->database()->table('callboard_posts')->where('id', 1)->value('interest_count'));

        [$status] = $this->request_(3, '1');
        $this->assertSame(422, $status, 'one request per member per post');

        [$status] = $this->request_(2, '1');
        $this->assertSame(422, $status, 'not on your own post');
        [$status] = $this->request_(4, '2');
        $this->assertSame(422, $status, 'not on a closed post');
        [$status] = $this->call('POST', '/api/callboard-interests', null, ['data' => ['type' => 'callboard-interests', 'attributes' => [], 'relationships' => ['post' => ['data' => ['type' => 'callboard-posts', 'id' => '1']]]]]);
        $this->assertContains($status, [400, 401]);

        [$status, $body] = $this->request_(4, '1', ['skill' => 'Cobol']);
        $this->assertSame(201, $status);
        $this->assertNull($body['data']['attributes']['skill'], 'a skill the post does not ask for is dropped');
    }

    #[Test]
    public function the_requests_are_private_to_the_author_and_the_member()
    {
        $this->request_(3, '1', ['message' => 'Private note']);

        $this->assertSame('Private note', $this->listed(2)[0]['attributes']['message'], 'the author reads it');
        $this->assertSame('Private note', $this->listed(3)[0]['attributes']['message'], 'the member reads their own');
        $this->assertSame('Private note', $this->listed(1)[0]['attributes']['message'], 'moderators read it');
        $this->assertSame([], $this->listed(4), 'other members see nothing');
        $this->assertSame([], $this->listed(null));
    }

    #[Test]
    public function with_the_public_setting_everyone_sees_who_but_never_the_note_or_an_email()
    {
        $this->setting('ernestdefoe-callboard.public_interest', true);
        $this->request_(3, '1', ['message' => 'Private note']);

        $public = $this->listed(4);
        $this->assertCount(1, $public);
        $this->assertArrayNotHasKey('message', $public[0]['attributes']);
        $this->assertArrayNotHasKey('message', $this->listed(null)[0]['attributes']);

        [, $raw] = $this->call('GET', '/api/callboard-interests', 4, null, ['filter' => ['post' => '1'], 'include' => 'user']);
        $this->assertStringNotContainsString('@machine.local', json_encode($raw));
        $this->assertStringNotContainsString('Private note', json_encode($raw));
    }

    #[Test]
    public function the_author_accepts_or_declines_and_the_member_is_told()
    {
        [, $a] = $this->request_(3, '1');
        [, $b] = $this->request_(4, '1');
        $patch = fn (int $as, string $id, string $status) => $this->call('PATCH', "/api/callboard-interests/$id", $as, ['data' => ['type' => 'callboard-interests', 'id' => $id, 'attributes' => ['status' => $status]]]);

        [$status] = $patch(3, $a['data']['id'], 'accepted');
        $this->assertContains($status, [403, 404], 'a member cannot accept their own request');

        $this->assertSame(200, $patch(2, $a['data']['id'], 'accepted')[0]);
        $this->assertSame(200, $patch(2, $b['data']['id'], 'declined')[0]);
        $this->assertSame([3, 4], $this->notified('callboardAnswered'));
        $this->assertSame(1, (int) $this->database()->table('callboard_posts')->where('id', 1)->value('interest_count'), 'declined requests are not counted');

        // Answered once: no going back and forth.
        [$status] = $patch(2, $a['data']['id'], 'declined');
        $this->assertNotSame(200, $status);
        $this->assertSame([3, 4], $this->notified('callboardAnswered'));

        // A member takes back a pending request only.
        [$status] = $this->call('DELETE', '/api/callboard-interests/'.$a['data']['id'], 3);
        $this->assertContains($status, [403, 404]);
    }

    #[Test]
    public function the_requests_list_costs_the_same_queries_for_one_or_twenty()
    {
        $now = Carbon::now();
        $this->database()->table('callboard_interests')->insert(['post_id' => 1, 'user_id' => 3, 'status' => 'pending', 'created_at' => $now]);
        foreach ([2, 1] as $viewer) {
            $this->listed($viewer);
        }
        $one = ['2' => $this->queries(fn () => $this->listed(2)), '1' => $this->queries(fn () => $this->listed(1))];

        $users = [];
        $rows = [];
        foreach (range(10, 29) as $id) {
            $users[] = ['id' => $id, 'username' => "extra$id", 'email' => "extra$id@machine.local", 'is_email_confirmed' => 1, 'joined_at' => $now, 'password' => 'x'];
            $rows[] = ['post_id' => 1, 'user_id' => $id, 'status' => $id % 2 ? 'accepted' : 'pending', 'skill' => 'Python', 'created_at' => $now];
        }
        $this->database()->table('users')->insert($users);
        $this->database()->table('group_user')->insert(array_map(fn ($u) => ['user_id' => $u['id'], 'group_id' => 4], $users));
        $this->database()->table('callboard_interests')->insert($rows);

        foreach (['2' => 2, '1' => 1] as $key => $viewer) {
            $many = $this->queries(fn () => $this->listed($viewer));
            $this->assertSame($one[$key], $many, "viewer $viewer: 1 request {$one[$key]} queries, 21 requests $many");
        }
    }

    #[Test]
    public function a_pending_request_is_withdrawn_and_its_alert_goes()
    {
        [, $a] = $this->request_(3, '1');
        [$status] = $this->call('DELETE', '/api/callboard-interests/'.$a['data']['id'], 3);
        $this->assertSame(204, $status);
        $this->assertSame([], $this->notified('callboardInterest'));
        $this->assertSame(0, (int) $this->database()->table('callboard_posts')->where('id', 1)->value('interest_count'));
    }
}
