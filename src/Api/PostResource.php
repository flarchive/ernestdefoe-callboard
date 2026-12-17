<?php

namespace ErnestDefoe\Callboard\Api;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Counts;
use ErnestDefoe\Callboard\DiscussionRules;
use ErnestDefoe\Callboard\Event\DiscussionWanted;
use ErnestDefoe\Callboard\Integration\Builds;
use ErnestDefoe\Callboard\Interest;
use ErnestDefoe\Callboard\Notification\Types;
use ErnestDefoe\Callboard\Post;
use ErnestDefoe\Callboard\PostWord;
use ErnestDefoe\Callboard\Settings;
use ErnestDefoe\Callboard\Skills;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Flarum\Discussion\Discussion;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Notification\Notification;
use Flarum\User\User;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Tobyz\JsonApiServer\Context as OriginalContext;
use WeakMap;

/**
 * A post on the board (callboard-posts). The author writes it; status, the end
 * date ("endsIn", in days), the linked discussion ("startDiscussion") and the
 * Garage build ("garageBuild") are changed with the same PATCH. Requests to
 * collaborate are their own resource (callboard-interests).
 *
 * @extends AbstractDatabaseResource<Post>
 */
class PostResource extends AbstractDatabaseResource
{
    /** @var WeakMap<Post, list<string>> Skills sent with the save, written once the post has its id. */
    private WeakMap $skills;

    /** @var WeakMap<Post, true> Posts whose author asked for the discussion to be started. */
    private WeakMap $startDiscussion;

    /** @var WeakMap<Post, list<int>> A deleted post's skills, read before the foreign keys take the rows. */
    private WeakMap $deletedSkills;

    public function __construct(
        private readonly Settings $settings,
        private readonly TranslatorInterface $translator,
        private readonly RateLimit $rateLimit,
        private readonly Counts $counts,
        private readonly Skills $skillTags,
        private readonly DiscussionRules $discussionRules,
        // Not $events: AbstractResource already has that property.
        private readonly Dispatcher $dispatcher,
        private readonly Builds $builds,
        private readonly Batch $batch,
        private readonly ConnectionInterface $db,
    ) {
        $this->skills = new WeakMap();
        $this->startDiscussion = new WeakMap();
        $this->deletedSkills = new WeakMap();
    }

    public function type(): string
    {
        return 'callboard-posts';
    }

    public function model(): string
    {
        return Post::class;
    }

    public function scope(Builder $query, OriginalContext $context): void
    {
        $query->whereVisibleTo($context->getActor());
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->paginate(24, 48)
                ->defaultInclude(['user'])
                ->eagerLoad(['skills'])
                // The authors' groups (staff see them) in one query, not one per author.
                ->eagerLoadWhenIncluded(['user' => ['user.groups']])
                ->defaultSort('-createdAt'),
            Endpoint\Show::make()
                ->defaultInclude(['user'])
                ->eagerLoad(['skills'])
                ->eagerLoadWhenIncluded(['user' => ['user.groups']]),
            Endpoint\Create::make()
                ->authenticated()
                ->can(Settings::POST)
                ->defaultInclude(['user']),
            Endpoint\Update::make()
                ->authenticated()
                ->can('update')
                ->defaultInclude(['user']),
            Endpoint\Delete::make()
                ->authenticated()
                ->can('delete'),
        ];
    }

    public function sorts(): array
    {
        return [
            SortColumn::make('createdAt'),
            SortColumn::make('lastActivityAt'),
            SortColumn::make('interestCount'),
            EndingSort::make('ending'),
        ];
    }

    public function creating(object $model, OriginalContext $context): ?object
    {
        /** @var Post $model */
        $actor = $context->getActor();

        // A quick check before the rate limit is spent; saveModel() checks again under a lock.
        if (! $actor->hasPermission(Settings::MODERATE)) {
            $this->assertRoom($actor->id, 'title');
        }
        // The admin's daily limit, and a burst cap a minute: enough to post a few calls, not to flood the board.
        if (! $actor->hasPermission(Settings::MODERATE) && ! $this->rateLimit->spend("callboard.posts.$actor->id", Settings::POSTS_PER_MINUTE, $this->settings->postsPerDay())) {
            throw $this->invalid('title', 'too_many_posts');
        }

        $model->user_id = (int) $actor->id;
        $model->status = Post::OPEN;
        $model->interest_count = 0;
        if (! $model->isDirty('expires_at')) {
            $model->expires_at = $this->endFrom($this->settings->defaultDays());
        }

        return $model;
    }

    public function saving(object $model, OriginalContext $context): ?object
    {
        /** @var Post $model */
        if ($model->isDirty('title')) {
            $model->slug = Str::slug($model->title) ?: 'post';
        }
        if ($model->isDirty(['title', 'summary', 'details', 'status', 'expires_at'])) {
            $model->last_activity_at = Carbon::now();
        }

        return $model;
    }

    /**
     * A new post, or one reopened or renewed after its end, counts against the author's
     * active-posts limit. The count and the save happen in one transaction holding a lock on
     * the author's user row, so two saves sent at once wait for each other instead of both
     * passing the count. (SQLite locks the whole database for a write, so it serialises them.).
     *
     * @param Post $model
     */
    protected function saveModel(Model $model, OriginalContext $context): void
    {
        $limited = $model->exists
            ? $model->isDirty(['status', 'expires_at']) && $model->isActive() && ! $this->wasActive($model)
            : ! $context->getActor()->hasPermission(Settings::MODERATE);

        if (! $limited) {
            $model->save();

            return;
        }

        $this->db->transaction(function () use ($model) {
            User::query()->whereKey($model->user_id)->lockForUpdate()->first(['id']);
            $this->assertRoom($model->user_id, $model->exists ? 'status' : 'title', $model->exists ? $model->id : null);
            $model->save();
        });
    }

    public function saved(object $model, OriginalContext $context): ?object
    {
        /** @var Post $model */
        if (isset($this->skills[$model])) {
            $this->skillTags->sync($model, $this->skills[$model]);
        }
        if (! $model->wasRecentlyCreated && $model->wasChanged('hidden_at') && ! isset($this->skills[$model])) {
            $this->counts->skills(array_values(array_map('intval', $model->skills()->pluck('callboard_skills.id')->all())));
        }
        if ($model->wasRecentlyCreated || $model->wasChanged(['title', 'summary']) || isset($this->skills[$model])) {
            PostWord::index($model->loadMissing('skills'));
        }

        return $model;
    }

    public function created(object $model, OriginalContext $context): ?object
    {
        /** @var Post $model */
        $actor = $context->getActor();
        $wanted = isset($this->startDiscussion[$model]) || $this->settings->discussionMode() === 'always';

        if ($wanted && $this->discussionRules->possible($actor)) {
            $this->dispatcher->dispatch(new DiscussionWanted($model, $actor, $context->request, quiet: true));
        }

        return $model;
    }

    public function updated(object $model, OriginalContext $context): ?object
    {
        /** @var Post $model */
        if (isset($this->startDiscussion[$model])) {
            $this->dispatcher->dispatch(new DiscussionWanted($model, $context->getActor(), $context->request));
        }

        return $model;
    }

    public function deleting(object $model, OriginalContext $context): void
    {
        /** @var Post $model */
        $interests = Interest::query()->where('post_id', $model->id)->pluck('id')->all();
        if ($interests) {
            Notification::query()->whereIn('type', Types::ABOUT_INTERESTS)->whereIn('subject_id', $interests)->delete();
        }
        Notification::query()->whereIn('type', Types::ABOUT_POSTS)->where('subject_id', $model->id)->delete();

        // Read before the rows go: their counts are worked out after.
        $this->deletedSkills[$model] = array_values(array_map('intval', $model->skills()->pluck('callboard_skills.id')->all()));
    }

    public function delete(object $model, OriginalContext $context): void
    {
        /** @var Post $model */
        Post::forget([$model->id]);
    }

    public function deleted(object $model, OriginalContext $context): void
    {
        /** @var Post $model */
        $this->counts->skills($this->deletedSkills[$model] ?? []);
    }

    public function fields(): array
    {
        return [
            ...$this->textFields(),
            ...$this->stateFields(),
            ...$this->linkFields(),
            ...$this->viewerFields(),
            Schema\Relationship\ToOne::make('user')
                ->type('users')
                ->includable(),
        ];
    }

    /** @return list<Schema\Attribute> */
    private function textFields(): array
    {
        $edits = fn (Post $p, Context $context) => ! $p->exists || $context->getActor()->can('update', $p);

        return [
            Schema\Str::make('title')->requiredOnCreate()->writable($edits)->minLength(3)->maxLength(120)
                ->set(fn (Post $p, string $value) => $p->title = trim($value)),
            Schema\Str::make('slug'),
            Schema\Str::make('summary')->requiredOnCreate()->writable($edits)->minLength(3)->maxLength(280)
                ->set(fn (Post $p, string $value) => $p->summary = trim($value)),
            Schema\Str::make('details')->nullable()->writable($edits)->maxLength(Post::MAX_DETAILS)
                ->set(fn (Post $p, ?string $value) => $p->details = trim((string) $value) === '' ? null : trim((string) $value)),
            Schema\Str::make('type')->requiredOnCreate()->writable($edits)
                ->in($this->settings->types()),
            Schema\Str::make('compensation')->nullable()->writable($edits)->in(Post::COMPENSATIONS),
            Schema\Str::make('color')->nullable()->writable($edits)->in(Post::COLORS)
                ->get(fn (Post $p) => $p->noteColor()),
            // Loaded with the board and the post page; a post that is a notification's subject has none
            // loaded and leaves them out rather than costing a query each.
            Schema\Arr::make('skills')->writable($edits)
                ->visible(fn (Post $p, Context $context) => $p->relationLoaded('skills') || $context->showing(self::class) || $context->creating(self::class) || $context->updating(self::class))
                ->rule('max:'.Post::MAX_SKILLS)
                ->get(fn (Post $p) => $p->skills->map(fn ($s) => ['name' => $s->name, 'slug' => $s->slug])->all())
                ->set(function (Post $p, mixed $value) {
                    $this->skills[$p] = $this->skillTags->clean(is_array($value) ? $value : []);
                }),
        ];
    }

    /** @return list<Schema\Attribute> */
    private function stateFields(): array
    {
        $edits = fn (Post $p, Context $context) => ! $p->exists || $context->getActor()->can('update', $p);

        return [
            Schema\Str::make('status')->writable(fn (Post $p, Context $context) => $p->exists && $context->getActor()->can('update', $p))
                ->in(Post::STATUSES),
            Schema\Str::make('state')->get(fn (Post $p) => $p->state()),
            Schema\DateTime::make('expiresAt')->property('expires_at')->nullable(),
            // Days from today the post runs for: 0 for no end (only when the admin allows it).
            Schema\Integer::make('endsIn')->hidden()->writable($edits)->min(0)->max(3650)
                ->set(function (Post $p, int $days) {
                    $p->expires_at = $this->endFrom($days);
                    $p->expiry_notified_at = null;
                }),
            Schema\Integer::make('interestCount')->property('interest_count'),
            Schema\Boolean::make('isHidden')
                ->writable(fn (Post $p, Context $context) => $p->exists && $context->getActor()->can('hide', $p))
                ->get(fn (Post $p) => $p->hidden_at !== null)
                ->set(fn (Post $p, bool $hidden) => $p->hidden_at = $hidden ? ($p->hidden_at ?? Carbon::now()) : null),
            Schema\DateTime::make('createdAt')->property('created_at'),
            Schema\DateTime::make('lastActivityAt')->property('last_activity_at')->nullable(),
        ];
    }

    /** @return list<Schema\Attribute> */
    private function linkFields(): array
    {
        $edits = fn (Post $p, Context $context) => $p->exists && $context->getActor()->can('update', $p);

        return [
            // The linked discussion: its id, slug and reply count, if the viewer may see it. Never its
            // title or posts: those are read on the discussion, under its own rules.
            Schema\Arr::make('discussion')->nullable()
                ->get(fn (Post $p, Context $context) => $p->discussion_id ? $this->batch->defer($context, 'discussion', $p->discussion_id, fn (array $ids) => $this->discussionsFor($ids, $context)) : null),
            Schema\Boolean::make('startDiscussion')->hidden()->writable(fn (Post $p, Context $context) => ! $p->exists || $context->getActor()->can('update', $p))
                ->set(function (Post $p, bool $start) {
                    if ($start) {
                        $this->startDiscussion[$p] = true;
                    }
                }),
            Schema\Arr::make('garage')->nullable()
                ->get(fn (Post $p, Context $context) => $p->garage_build_id ? $this->batch->defer($context, 'garage', $p->garage_build_id, fn (array $ids) => $this->builds->cards($ids, $context->getActor())) : null),
            Schema\Integer::make('garageBuild')->hidden()->nullable()->writable($edits)
                ->set(fn (Post $p, ?int $id, Context $context) => $this->linkBuild($p, $id, $context)),
        ];
    }

    /** @return list<Schema\Attribute> */
    private function viewerFields(): array
    {
        $actor = fn (Context $context) => $context->getActor();

        return [
            // The viewer's own request on this post: id and status (never someone else's).
            Schema\Arr::make('viewerInterest')->nullable()
                ->get(fn (Post $p, Context $context) => $actor($context)->isGuest() ? null : $this->batch->defer($context, 'mine', $p->id, fn (array $ids) => $this->viewerInterests($ids, $context))),
            Schema\Boolean::make('canEdit')->get(fn (Post $p, Context $context) => $actor($context)->can('update', $p)),
            Schema\Boolean::make('canDelete')->get(fn (Post $p, Context $context) => $actor($context)->can('delete', $p)),
            Schema\Boolean::make('canHide')->get(fn (Post $p, Context $context) => $actor($context)->can('hide', $p)),
            Schema\Boolean::make('canRequest')->get(fn (Post $p, Context $context) => $actor($context)->can('request', $p)),
            Schema\Boolean::make('canStartDiscussion')
                ->visible(fn (Post $p, Context $context) => ! $context->listing())
                ->get(fn (Post $p, Context $context) => $actor($context)->can('update', $p) && $this->discussionRules->possible($actor($context))),
        ];
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{id: int, slug: string, commentCount: int, lastPostedAt: string|null}>
     */
    private function discussionsFor(array $ids, Context $context): array
    {
        $found = [];
        foreach (Discussion::query()->whereVisibleTo($context->getActor())->whereIn('discussions.id', $ids)->get(['discussions.id', 'discussions.slug', 'discussions.comment_count', 'discussions.last_posted_at']) as $d) {
            $found[$d->id] = ['id' => $d->id, 'slug' => (string) $d->slug, 'commentCount' => (int) $d->comment_count, 'lastPostedAt' => $d->last_posted_at?->toIso8601String()];
        }

        return $found;
    }

    /**
     * @param list<int> $ids
     * @return array<int, array{id: int, status: string}>
     */
    private function viewerInterests(array $ids, Context $context): array
    {
        $found = [];
        foreach (Interest::query()->where('user_id', $context->getActor()->id)->whereIn('post_id', $ids)->get(['id', 'post_id', 'status']) as $i) {
            $found[$i->post_id] = ['id' => $i->id, 'status' => $i->status];
        }

        return $found;
    }

    /** Link a Garage build the author owns (and can see), or unlink. A post that became a team build is filled. */
    private function linkBuild(Post $post, ?int $buildId, Context $context): void
    {
        if ($buildId === null || $buildId === 0) {
            $post->garage_build_id = null;

            return;
        }
        if ($post->user_id !== (int) $context->getActor()->id || ! $this->builds->ownedBy($buildId, $context->getActor())) {
            throw $this->invalid('garageBuild', 'build_not_yours');
        }

        $post->garage_build_id = $buildId;
        $post->status = Post::FILLED;
    }

    /** The end date for a post that runs `$days` days from today, within the admin's limit. */
    private function endFrom(int $days): ?Carbon
    {
        $max = $this->settings->maxDays();
        if ($days <= 0) {
            return $max > 0 ? Carbon::now()->addDays($max) : null;
        }

        return Carbon::now()->addDays($max > 0 ? min($days, $max) : $days);
    }

    /** Whether the post was active before this save. */
    private function wasActive(Post $post): bool
    {
        $end = $post->getOriginal('expires_at');

        return in_array($post->getOriginal('status'), Post::ACTIVE, true) && ($end === null || Carbon::parse($end)->isFuture());
    }

    /** A member's active posts stay under the admin's limit. */
    private function assertRoom(int $userId, string $field, ?int $except = null): void
    {
        $max = $this->settings->maxActive();
        if ($max === 0) {
            return;
        }

        $active = Post::query()->active()->where('user_id', $userId)->when($except, fn (Builder $q) => $q->whereKeyNot($except))->count();
        if ($active >= $max) {
            throw $this->invalid($field, 'too_many_active', ['count' => $max]);
        }
    }

    /** @param array<string, mixed> $params */
    private function invalid(string $field, string $key, array $params = []): ValidationException
    {
        return new ValidationException([$field => $this->translator->trans("ernestdefoe-callboard.api.$key", $params)]);
    }
}
