<?php

namespace ErnestDefoe\Callboard\Api;

use ErnestDefoe\Callboard\Features;
use ErnestDefoe\Callboard\Post;
use ErnestDefoe\Callboard\Settings;
use Flarum\Api\Context;
use Flarum\Api\Schema;

/** What the forum's JavaScript needs to know: the viewer's abilities, the settings and which bridges are on. */
class ForumFields
{
    public function __construct(private readonly Settings $settings, private readonly Features $features)
    {
    }

    /** @return list<Schema\Attribute> */
    public function __invoke(): array
    {
        $can = fn (string $permission) => fn (object $forum, Context $context) => $context->getActor()->hasPermission($permission);

        return [
            Schema\Boolean::make('callboardCanView')->get($can(Settings::VIEW)),
            Schema\Boolean::make('callboardCanPost')->get($can(Settings::POST)),
            Schema\Boolean::make('callboardCanModerate')->get($can(Settings::MODERATE)),
            Schema\Arr::make('callboardTypes')->get(fn () => $this->settings->types()),
            Schema\Arr::make('callboardColors')->get(fn () => Post::COLORS),
            Schema\Integer::make('callboardDefaultDays')->get(fn () => $this->settings->defaultDays()),
            Schema\Integer::make('callboardMaxDays')->get(fn () => $this->settings->maxDays()),
            Schema\Boolean::make('callboardPublicInterest')->get(fn () => $this->settings->publicInterest()),
            Schema\Str::make('callboardDiscussionMode')->get(fn () => $this->settings->discussionMode()),
            // With flarum/tags, discussions can start only once the admin has picked their tag
            // (a setting read, no query; per-tag permissions are checked when one starts).
            Schema\Boolean::make('callboardDiscussionReady')->get(fn () => ! $this->features->tags || $this->settings->discussionTag() !== null),
            // Set by Extend\Conditional (extend.php): the server's view of which bridges are on,
            // so the buttons and the server rules agree.
            Schema\Arr::make('callboardBridges')->get(fn () => [
                'messages' => $this->features->messages,
                'garage' => $this->features->garage,
                'corkboard' => $this->features->corkboard,
            ]),
        ];
    }
}
