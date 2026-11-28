<?php

namespace ErnestDefoe\Callboard\Access;

use ErnestDefoe\Callboard\Interest;
use ErnestDefoe\Callboard\Post;
use ErnestDefoe\Callboard\Settings;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who sees a request. Always: the member who sent it, the post's author and
 * moderators. With the "public interest" setting on, also everyone who sees
 * the post, for requests that weren't declined. The note inside a request is
 * a separate rule (InterestPolicy::read): it never goes public.
 */
class ScopeInterestVisibility
{
    public function __construct(private readonly Settings $settings)
    {
    }

    public function __invoke(User $actor, Builder $query): void
    {
        if ($actor->hasPermission(Settings::MODERATE)) {
            return;
        }

        $public = $this->settings->publicInterest();
        if ($actor->isGuest() && ! $public) {
            $query->whereIn('callboard_interests.id', []);

            return;
        }

        $query->where(function (Builder $q) use ($actor, $public) {
            if (! $actor->isGuest()) {
                $q->where('callboard_interests.user_id', $actor->id)
                    ->orWhereIn('callboard_interests.post_id', Post::query()->select('id')->where('user_id', $actor->id));
            }

            if ($public) {
                $q->orWhere(fn (Builder $q) => $q->where('callboard_interests.status', '!=', Interest::DECLINED)
                    ->whereIn('callboard_interests.post_id', Post::query()->whereVisibleTo($actor)->select('callboard_posts.id')));
            }
        });
    }
}
