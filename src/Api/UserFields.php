<?php

namespace ErnestDefoe\Callboard\Api;

use ErnestDefoe\Callboard\Post;
use Flarum\Api\Context;
use Flarum\Api\Resource\UserResource;
use Flarum\Api\Schema;
use Flarum\User\User;

/**
 * `callboardPostCount` for the profile tab: the member's posts the viewer may
 * see. Only on a profile (one user shown): one query there, none in lists.
 */
class UserFields
{
    /** @return list<Schema\Attribute> */
    public function __invoke(): array
    {
        return [
            Schema\Integer::make('callboardPostCount')
                ->visible(fn (User $user, Context $context) => $context->showing(UserResource::class))
                ->get(fn (User $user, Context $context) => Post::query()->whereVisibleTo($context->getActor())->where('callboard_posts.user_id', $user->id)->count()),
        ];
    }
}
