<?php

namespace ErnestDefoe\Callboard\Listener;

use ErnestDefoe\Callboard\Erasure;
use Flarum\User\Event\Deleting;

/** A member being deleted takes their posts and requests with them, before the foreign keys cascade. */
class ForgetDeletedUser
{
    public function __construct(private readonly Erasure $erasure)
    {
    }

    public function handle(Deleting $event): void
    {
        $this->erasure->forget($event->user);
    }
}
