<?php

namespace ErnestDefoe\Callboard\Listener;

use ErnestDefoe\Callboard\Discussions;
use ErnestDefoe\Callboard\Event\DiscussionWanted;
use Flarum\Foundation\ValidationException;
use Flarum\User\Exception\PermissionDeniedException;
use Psr\Log\LoggerInterface;

class StartDiscussion
{
    public function __construct(private readonly Discussions $discussions, private readonly LoggerInterface $log)
    {
    }

    public function handle(DiscussionWanted $event): void
    {
        try {
            $this->discussions->start($event->post, $event->actor, $event->request);
        } catch (ValidationException|PermissionDeniedException $e) {
            if (! $event->quiet) {
                throw $e;
            }
            $this->log->warning('[callboard] post '.$event->post->id.' kept without its discussion: '.$e->getMessage());
        }
    }
}
