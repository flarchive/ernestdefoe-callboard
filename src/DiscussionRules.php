<?php

namespace ErnestDefoe\Callboard;

use Flarum\Tags\Tag;
use Flarum\User\User;

/**
 * Whether a member could start a post's discussion now: allowed to start discussions
 * and, with flarum/tags, allowed to start one in the admin's tag (per-tag permissions),
 * or allowed to skip tags when no tag is set. Asked on a post's own page and on save,
 * never per post in a list.
 */
class DiscussionRules
{
    public function __construct(private readonly Features $features, private readonly Settings $settings)
    {
    }

    public function possible(User $actor): bool
    {
        if (! $this->features->tags) {
            return $actor->can('startDiscussion');
        }

        $tagId = $this->settings->discussionTag();
        if ($tagId === null) {
            return $actor->can('startDiscussion') && $actor->hasPermission('bypassTagCounts');
        }

        $tag = Tag::query()->whereVisibleTo($actor)->find($tagId);

        return $tag !== null && $actor->can('startDiscussion', $tag);
    }
}
