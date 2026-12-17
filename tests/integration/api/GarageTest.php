<?php

namespace ErnestDefoe\Callboard\Tests\integration\api;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Tests\integration\CallboardTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The Garage bridge: a post links only to a build its author owns, shows the
 * build to those who may see it, follows each accepted member onto the team,
 * and the profile lists posts whose team build a member joined.
 */
class GarageTest extends CallboardTestCase
{
    protected array $enable = ['ernestdefoe-garage', 'ernestdefoe-callboard'];

    protected function data(): array
    {
        $now = Carbon::now();
        $build = ['category_id' => 1, 'stage' => 'in_progress', 'specs' => null, 'last_activity_at' => $now, 'entry_count' => 0, 'like_count' => 0, 'comment_count' => 0, 'follower_count' => 0];

        return [
            'garage_categories' => [['id' => 1, 'name' => 'Software', 'slug' => 'software', 'position' => 0, 'build_count' => 2]],
            'garage_builds' => [
                ['id' => 1, 'user_id' => 2, 'title' => 'Habit app', 'slug' => 'habit-app', 'published_at' => $now] + $build,
                ['id' => 2, 'user_id' => 2, 'title' => 'Draft', 'slug' => 'draft', 'published_at' => null] + $build,
                ['id' => 3, 'user_id' => 4, 'title' => 'Not yours', 'slug' => 'not-yours', 'published_at' => $now] + $build,
            ],
            'garage_members' => [['id' => 1, 'build_id' => 1, 'user_id' => 3, 'role' => 'Backend', 'status' => 'accepted', 'invited_by' => 2, 'created_at' => $now, 'accepted_at' => $now]],
            'callboard_posts' => [$this->row(1, 2), $this->row(2, 2)],
            'callboard_interests' => [
                ['id' => 1, 'post_id' => 1, 'user_id' => 3, 'skill' => 'Python', 'status' => 'accepted', 'created_at' => $now],
                ['id' => 2, 'post_id' => 1, 'user_id' => 5, 'skill' => null, 'status' => 'accepted', 'created_at' => $now],
            ],
        ];
    }

    #[Test]
    public function a_post_links_only_to_a_build_its_author_owns_and_is_then_filled()
    {
        [$status] = $this->patchPost(2, '1', ['garageBuild' => 3]);
        $this->assertSame(422, $status);

        [$status, $body] = $this->patchPost(2, '1', ['garageBuild' => 1]);
        $this->assertSame(200, $status, json_encode($body));
        $this->assertSame('filled', $body['data']['attributes']['state']);
        $this->assertSame(['id' => 1, 'slug' => 'habit-app', 'title' => 'Habit app', 'stage' => 'in_progress', 'published' => true], $body['data']['attributes']['garage']);
    }

    #[Test]
    public function a_draft_build_is_shown_to_its_owner_only()
    {
        $this->database()->table('callboard_posts')->where('id', 2)->update(['garage_build_id' => 2]);

        [, $owner] = $this->call('GET', '/api/callboard-posts/2', 2);
        $this->assertSame('Draft', $owner['data']['attributes']['garage']['title'] ?? null);
        [, $other] = $this->call('GET', '/api/callboard-posts/2', 4);
        $this->assertNull($other['data']['attributes']['garage']);
    }

    #[Test]
    public function each_accepted_member_shows_their_place_on_the_team_and_the_profile_lists_teams_joined()
    {
        $this->database()->table('callboard_posts')->where('id', 1)->update(['garage_build_id' => 1]);

        [, $body] = $this->call('GET', '/api/callboard-interests', 2, null, ['filter' => ['post' => '1']]);
        $team = array_column(array_map(fn ($i) => ['id' => $i['id'], 'team' => $i['attributes']['team'] ?? null], $body['data']), 'team', 'id');
        $this->assertSame(['1' => 'accepted', '2' => null], $team);

        $this->assertSame(['1'], $this->board(null, ['team' => 'member3']));
        $this->assertSame([], $this->board(null, ['team' => 'member5']));
        $this->assertSame([], $this->board(null, ['team' => 'normal']), "the owner's own posts aren't teams joined");
    }
}
