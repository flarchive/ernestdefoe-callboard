<?php

namespace ErnestDefoe\Callboard\Console;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Notification\ExpiringBlueprint;
use ErnestDefoe\Callboard\Post;
use Flarum\Notification\NotificationSyncer;
use Illuminate\Console\Command;

/**
 * Daily: authors of posts that end within three days are told once, so they
 * can renew. Posts end on their own at their date (the board reads the date);
 * this only reminds. Paged by 200; the reminder is marked before it is sent.
 */
class RemindCommand extends Command
{
    /** @var string */
    protected $signature = 'callboard:remind';

    /** @var string */
    protected $description = 'Remind authors whose Callboard posts end within three days.';

    /** How many days before its end a post's author is reminded. */
    public const DAYS_BEFORE = 3;

    public function __construct(private readonly NotificationSyncer $notifications)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $now = Carbon::now();
        $sent = 0;

        Post::query()->active()
            ->whereNull('callboard_posts.hidden_at')
            ->whereNull('callboard_posts.expiry_notified_at')
            ->where('callboard_posts.expires_at', '<=', $now->copy()->addDays(self::DAYS_BEFORE))
            ->with('user')
            ->chunkById(200, function ($posts) use ($now, &$sent) {
                Post::query()->whereIn('id', $posts->modelKeys())->toBase()->update(['expiry_notified_at' => $now]);
                foreach ($posts as $post) {
                    if ($post->user) {
                        $this->notifications->sync(new ExpiringBlueprint($post), [$post->user]);
                        $sent++;
                    }
                }
            });

        $this->info("Reminded $sent authors.");

        return self::SUCCESS;
    }
}
