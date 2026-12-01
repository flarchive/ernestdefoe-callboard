<?php

namespace ErnestDefoe\Callboard\Access;

use ErnestDefoe\Callboard\Post;
use ErnestDefoe\Callboard\Settings;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;

/**
 * The author edits, closes, renews and deletes their own post; moderators can
 * do all of that and hide it. Other members with `ernestdefoe-callboard.request`
 * may say they're interested while the post is active.
 */
class PostPolicy extends AbstractPolicy
{
    public function update(User $actor, Post $post): ?string
    {
        return $this->owns($actor, $post) || $actor->hasPermission(Settings::MODERATE) ? $this->allow() : $this->deny();
    }

    public function delete(User $actor, Post $post): ?string
    {
        return $this->update($actor, $post);
    }

    public function hide(User $actor, Post $post): ?string
    {
        return $actor->hasPermission(Settings::MODERATE) ? $this->allow() : $this->deny();
    }

    public function request(User $actor, Post $post): ?string
    {
        return ! $actor->isGuest()
            && ! $this->owns($actor, $post)
            && $actor->hasPermission(Settings::REQUEST)
            && $post->hidden_at === null
            && $post->isActive()
            ? $this->allow() : $this->deny();
    }

    private function owns(User $actor, Post $post): bool
    {
        return ! $actor->isGuest() && $post->user_id === (int) $actor->id;
    }
}
