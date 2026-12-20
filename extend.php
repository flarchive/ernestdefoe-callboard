<?php

/*
 * Callboard: a light sticky-note board of collaboration calls.
 *
 * Members post what they're looking for or offering (a type, an optional
 * paid/volunteer, skill tags, a status and an optional end date). Others say
 * "I'm interested" with the skill they bring and a short note, which only the
 * author reads; the author accepts or declines. Comments live in a linked
 * discussion. Optional bridges: Garage (turn a post into a team build),
 * Corkboard (put its discussion on a board), Dossier (skill suggestions) and
 * flarum/messages ("Message them").
 *
 * The board and its windows are lazy chunks: a forum page that isn't the board
 * loads only the routes, the sidebar link, the profile tab and the notifications.
 */

use ErnestDefoe\Callboard\Access;
use ErnestDefoe\Callboard\Api;
use ErnestDefoe\Callboard\CallboardServiceProvider;
use ErnestDefoe\Callboard\Console\RemindCommand;
use ErnestDefoe\Callboard\Event\DiscussionWanted;
use ErnestDefoe\Callboard\Extend\Feature;
use ErnestDefoe\Callboard\Gdpr\CallboardData;
use ErnestDefoe\Callboard\Http\BoardPageContent;
use ErnestDefoe\Callboard\Integration;
use ErnestDefoe\Callboard\Interest;
use ErnestDefoe\Callboard\Listener\ForgetDeletedUser;
use ErnestDefoe\Callboard\Listener\StartDiscussion;
use ErnestDefoe\Callboard\Notification\AnsweredBlueprint;
use ErnestDefoe\Callboard\Notification\ExpiringBlueprint;
use ErnestDefoe\Callboard\Notification\InterestBlueprint;
use ErnestDefoe\Callboard\Post;
use ErnestDefoe\Callboard\Search;
use ErnestDefoe\Callboard\Skill;
use Flarum\Api\Resource\ForumResource;
use Flarum\Api\Resource\UserResource;
use Flarum\Extend;
use Flarum\Gdpr\Extend\UserData;
use Flarum\Search\Database\DatabaseSearchDriver;
use Flarum\User\Event\Deleting;
use Illuminate\Console\Scheduling\Event;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        // 🚨 Not optional: the board and its windows are chunks in here, and undeclared chunks 404.
        ->jsDirectory(__DIR__.'/js/dist/forum')
        ->route('/callboard', 'callboard', BoardPageContent::class)
        ->route('/callboard/{id:\d+}[-{slug}]', 'callboard.post', BoardPageContent::class)
        ->route('/u/{username}/callboard', 'user.callboard'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js')
        ->css(__DIR__.'/less/admin.less'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ServiceProvider())
        ->register(CallboardServiceProvider::class),

    (new Extend\View())
        ->namespace('ernestdefoe-callboard', __DIR__.'/views'),

    new Extend\ApiResource(Api\PostResource::class),
    new Extend\ApiResource(Api\InterestResource::class),
    new Extend\ApiResource(Api\SkillResource::class),

    (new Extend\ApiResource(ForumResource::class))
        ->fields(Api\ForumFields::class),

    (new Extend\ApiResource(UserResource::class))
        ->fields(Api\UserFields::class),

    // String literals, not Settings constants: this runs while Flarum boots, and a class this
    // extension autoloads here fatals every request mid-deploy.
    (new Extend\Settings())
        ->default('ernestdefoe-callboard.type_looking', true)
        ->default('ernestdefoe-callboard.type_offering', true)
        ->default('ernestdefoe-callboard.type_specialist', true)
        ->default('ernestdefoe-callboard.type_project', true)
        ->default('ernestdefoe-callboard.default_days', 30)
        ->default('ernestdefoe-callboard.max_days', 90)
        ->default('ernestdefoe-callboard.max_active', 5)
        ->default('ernestdefoe-callboard.posts_per_day', 10)
        ->default('ernestdefoe-callboard.requests_per_day', 40)
        ->default('ernestdefoe-callboard.public_interest', false)
        ->default('ernestdefoe-callboard.discussion_mode', 'click')
        ->default('ernestdefoe-callboard.discussion_tag', 'none')
        ->default('ernestdefoe-callboard.nav', true)
        ->serializeToForum('callboardNav', 'ernestdefoe-callboard.nav', 'boolval'),

    (new Extend\SearchDriver(DatabaseSearchDriver::class))
        ->addSearcher(Post::class, Search\PostSearcher::class)
        ->addFilter(Search\PostSearcher::class, Search\Filter\TypeFilter::class)
        ->addFilter(Search\PostSearcher::class, Search\Filter\CompensationFilter::class)
        ->addFilter(Search\PostSearcher::class, Search\Filter\StateFilter::class)
        ->addFilter(Search\PostSearcher::class, Search\Filter\SkillFilter::class)
        ->addFilter(Search\PostSearcher::class, Search\Filter\AuthorFilter::class)
        ->addFilter(Search\PostSearcher::class, Search\Filter\TeamFilter::class)
        ->addFilter(Search\PostSearcher::class, Search\Filter\TextFilter::class)
        ->addSearcher(Interest::class, Search\InterestSearcher::class)
        ->addFilter(Search\InterestSearcher::class, Search\Filter\InterestPostFilter::class)
        ->addSearcher(Skill::class, Search\SkillSearcher::class)
        ->addFilter(Search\SkillSearcher::class, Search\Filter\SkillPrefixFilter::class),

    (new Extend\ModelVisibility(Post::class))
        ->scope(Access\ScopePostVisibility::class),
    (new Extend\ModelVisibility(Interest::class))
        ->scope(Access\ScopeInterestVisibility::class),

    (new Extend\Policy())
        ->modelPolicy(Post::class, Access\PostPolicy::class)
        ->modelPolicy(Interest::class, Access\InterestPolicy::class),

    (new Extend\Notification())
        ->type(InterestBlueprint::class, ['alert', 'email'])
        ->type(AnsweredBlueprint::class, ['alert', 'email'])
        ->type(ExpiringBlueprint::class, ['alert', 'email']),

    (new Extend\Console())
        ->command(RemindCommand::class)
        ->schedule(RemindCommand::class, function (Event $event): void {
            $event->daily();
        }),

    (new Extend\Event())
        ->listen(Deleting::class, ForgetDeletedUser::class)
        ->listen(DiscussionWanted::class, StartDiscussion::class),

    // Each bridge only while its extension is enabled: a flag the code reads (Features), and
    // for Garage and Dossier the reader that replaces the empty default.
    (new Extend\Conditional())
        ->whenExtensionEnabled('flarum-tags', fn () => [new Feature('tags')])
        ->whenExtensionEnabled('flarum-messages', fn () => [new Feature('messages')])
        ->whenExtensionEnabled('ernestdefoe-corkboard', fn () => [new Feature('corkboard')])
        ->whenExtensionEnabled('ernestdefoe-garage', fn () => [
            new Feature('garage'),
            (new Extend\ServiceProvider())->register(Integration\GarageProvider::class),
        ])
        ->whenExtensionEnabled('ernestdefoe-dossier', fn () => [
            (new Extend\ServiceProvider())->register(Integration\DossierProvider::class),
        ])
        ->whenExtensionEnabled('flarum-gdpr', fn () => [
            (new UserData())->addType(CallboardData::class),
        ]),
];
