<?php

namespace ErnestDefoe\Callboard;

use ErnestDefoe\Callboard\Notification\Types;
use Flarum\Notification\Notification;
use Flarum\User\User;

/**
 * A member's Callboard, gone: their posts (with their skills, words and the
 * requests on them) and their own requests, the counts on other members'
 * posts worked out again, and the notifications about any of it removed.
 * Runs on `Deleting` (before the foreign keys cascade) and as the GDPR type's
 * erasure.
 */
class Erasure
{
    public function __construct(private readonly Counts $counts)
    {
    }

    public function forget(User $user): void
    {
        $posts = Post::query()->where('user_id', $user->id)->pluck('id')->all();
        $skills = $posts ? Skill::query()->whereIn('id', fn ($q) => $q->select('skill_id')->from('callboard_post_skill')->whereIn('post_id', $posts))->pluck('id')->all() : [];

        $interests = Interest::query()->where('user_id', $user->id)->get(['id', 'post_id']);
        $onPosts = $posts ? Interest::query()->whereIn('post_id', $posts)->pluck('id')->all() : [];

        Notification::query()->whereIn('type', Types::ABOUT_INTERESTS)->whereIn('subject_id', [...$interests->modelKeys(), ...$onPosts])->delete();
        if ($posts) {
            Notification::query()->whereIn('type', Types::ABOUT_POSTS)->whereIn('subject_id', $posts)->delete();
        }

        Interest::query()->where('user_id', $user->id)->delete();
        Post::forget($posts);

        $this->counts->interests($interests->pluck('post_id')->diff($posts)->all());
        $this->counts->skills($skills);
    }
}
