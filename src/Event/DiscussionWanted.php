<?php

namespace ErnestDefoe\Callboard\Event;

use ErnestDefoe\Callboard\Post;
use Flarum\User\User;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A post's discussion should be started now (the author asked, or the forum
 * starts one with every post). An event, not a call: starting it goes through
 * core's JSON:API, which builds every resource, Callboard's among them.
 */
class DiscussionWanted
{
    public function __construct(
        public readonly Post $post,
        public readonly User $actor,
        public readonly ServerRequestInterface $request,
        // With a new post: if the discussion can't be started (a tag rule, say), the post is
        // kept and the reason logged, instead of the member seeing an error for a saved post.
        public readonly bool $quiet = false,
    ) {
    }
}
