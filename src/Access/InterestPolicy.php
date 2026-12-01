<?php

namespace ErnestDefoe\Callboard\Access;

use ErnestDefoe\Callboard\Interest;
use ErnestDefoe\Callboard\Settings;
use Flarum\User\Access\AbstractPolicy;
use Flarum\User\User;

/**
 * The post's author accepts or declines; the member who sent a request can
 * take it back while it waits; moderators can remove any. The note is read by
 * those three only, whatever the "public interest" setting says.
 */
class InterestPolicy extends AbstractPolicy
{
    public function answer(User $actor, Interest $interest): ?string
    {
        return ! $actor->isGuest() && $interest->post && $interest->post->user_id === (int) $actor->id ? $this->allow() : $this->deny();
    }

    public function delete(User $actor, Interest $interest): ?string
    {
        if ($actor->hasPermission(Settings::MODERATE)) {
            return $this->allow();
        }

        return ! $actor->isGuest() && $interest->user_id === (int) $actor->id && $interest->status === Interest::PENDING ? $this->allow() : $this->deny();
    }

    public function read(User $actor, Interest $interest): ?string
    {
        if ($actor->isGuest()) {
            return $this->deny();
        }

        return $interest->user_id === (int) $actor->id
            || $actor->hasPermission(Settings::MODERATE)
            || ($interest->post && $interest->post->user_id === (int) $actor->id)
            ? $this->allow() : $this->deny();
    }
}
