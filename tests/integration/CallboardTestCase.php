<?php

namespace ErnestDefoe\Callboard\Tests\integration;

use Carbon\Carbon;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\ConsoleTestCase;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;

/**
 * Members 2 (normal user, the usual author), 3–6 (members), 1 (admin). Helpers
 * to call the API and to make posts the way the board does.
 */
abstract class CallboardTestCase extends ConsoleTestCase
{
    use RetrievesAuthorizedUsers;

    /** @var list<string> */
    protected array $enable = ['ernestdefoe-callboard'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->forgetRateLimits();
        $this->extension(...$this->enable);

        $users = [$this->normalUser()];
        foreach (range(3, 6) as $id) {
            $users[] = ['id' => $id, 'username' => "member$id", 'email' => "member$id@machine.local", 'is_email_confirmed' => 1];
        }
        $this->prepareDatabase([User::class => $users] + $this->data());
    }

    /** The rate limits live in the file cache, which outlives a test (and a run on another database). */
    private function forgetRateLimits(): void
    {
        $cache = __DIR__.'/../../vendor/flarum/testing/src/integration/tmp/storage/cache';
        if (! is_dir($cache)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($cache, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }
    }

    /** @return array<string, list<array<string, mixed>>> */
    protected function data(): array
    {
        return [];
    }

    /** @return array{int, array<string, mixed>|null} */
    protected function call(string $method, string $path, ?int $as, ?array $json = null, array $query = []): array
    {
        $request = $this->request($method, $path, array_filter(['authenticatedAs' => $as, 'json' => $json]));
        if ($query) {
            $request = $request->withQueryParams($query);
        }
        $response = $this->send($request);

        return [$response->getStatusCode(), json_decode((string) $response->getBody(), true)];
    }

    /** @return array{int, array<string, mixed>|null} */
    protected function createPost(int $as, array $attributes = []): array
    {
        return $this->call('POST', '/api/callboard-posts', $as, ['data' => [
            'type' => 'callboard-posts',
            'attributes' => $attributes + ['title' => 'Backend developer wanted', 'summary' => 'FastAPI and PostgreSQL for a habit tracker.', 'type' => 'specialist'],
        ]]);
    }

    /** @return array{int, array<string, mixed>|null} */
    protected function patchPost(int $as, string $id, array $attributes): array
    {
        return $this->call('PATCH', "/api/callboard-posts/$id", $as, ['data' => ['type' => 'callboard-posts', 'id' => $id, 'attributes' => $attributes]]);
    }

    /** @return array{int, array<string, mixed>|null} */
    protected function request_(int $as, string $postId, array $attributes = []): array
    {
        return $this->call('POST', '/api/callboard-interests', $as, ['data' => [
            'type' => 'callboard-interests',
            'attributes' => $attributes,
            'relationships' => ['post' => ['data' => ['type' => 'callboard-posts', 'id' => $postId]]],
        ]]);
    }

    /** @return list<string> ids of the posts the board lists */
    protected function board(?int $as, array $filter = [], ?string $sort = null): array
    {
        [$status, $body] = $this->call('GET', '/api/callboard-posts', $as, null, array_filter(['filter' => $filter, 'sort' => $sort]));
        $this->assertSame(200, $status, json_encode($body));

        return array_map(fn ($p) => $p['id'], $body['data']);
    }

    /** A post row straight into the table (for states the API makes over time). */
    protected function row(int $id, int $user, array $columns = []): array
    {
        $now = Carbon::now();

        return $columns + ['id' => $id, 'user_id' => $user, 'title' => "Post $id", 'slug' => "post-$id", 'summary' => 'A summary', 'type' => 'looking', 'status' => 'open', 'interest_count' => 0, 'created_at' => $now->copy()->subMinutes(100 - $id), 'updated_at' => $now, 'last_activity_at' => $now];
    }

    /** How many queries a call makes. */
    protected function queries(callable $call): int
    {
        $count = 0;
        $this->app()->getContainer()->make(ConnectionInterface::class)->listen(function () use (&$count) {
            $count++;
        });
        $call();

        return $count;
    }

    /** @return list<int> */
    protected function notified(string $type): array
    {
        return $this->database()->table('notifications')->where('type', $type)->orderBy('user_id')->pluck('user_id')->map(fn ($id) => (int) $id)->all();
    }
}
