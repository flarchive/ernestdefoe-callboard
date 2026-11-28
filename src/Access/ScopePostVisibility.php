<?php

namespace ErnestDefoe\Callboard\Access;

use ErnestDefoe\Callboard\Settings;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who sees a post: anyone with `ernestdefoe-callboard.view`; a post a moderator
 * hid only its author and moderators. Ended posts stay visible (the board's
 * default filter leaves them out, a link to one still works).
 */
class ScopePostVisibility
{
    public function __invoke(User $actor, Builder $query): void
    {
        if (! $actor->hasPermission(Settings::VIEW)) {
            $query->whereIn('callboard_posts.id', []);

            return;
        }

        if ($actor->hasPermission(Settings::MODERATE)) {
            return;
        }

        $query->where(function (Builder $q) use ($actor) {
            $q->whereNull('callboard_posts.hidden_at');

            if (! $actor->isGuest()) {
                $q->orWhere('callboard_posts.user_id', $actor->id);
            }
        });
    }
}
