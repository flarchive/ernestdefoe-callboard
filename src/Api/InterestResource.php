<?php

namespace ErnestDefoe\Callboard\Api;

use Carbon\Carbon;
use ErnestDefoe\Callboard\Counts;
use ErnestDefoe\Callboard\Integration\Builds;
use ErnestDefoe\Callboard\Interest;
use ErnestDefoe\Callboard\Notification\AnsweredBlueprint;
use ErnestDefoe\Callboard\Notification\InterestBlueprint;
use ErnestDefoe\Callboard\Notification\Types;
use ErnestDefoe\Callboard\Settings;
use ErnestDefoe\Callboard\Skill;
use Flarum\Api\Context;
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\AbstractDatabaseResource;
use Flarum\Api\Schema;
use Flarum\Api\Sort\SortColumn;
use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use Flarum\Notification\Notification;
use Flarum\Notification\NotificationSyncer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Tobyz\JsonApiServer\Context as OriginalContext;

/**
 * "I'm interested" (callboard-interests): a member sends one per post (create),
 * the post's author accepts or declines it (update status), the member takes
 * it back while it waits (delete). The author is told of a new one, the member
 * of the answer. The note is read only by the member, the author and
 * moderators: it is hidden from everyone else even when the list is public.
 *
 * @extends AbstractDatabaseResource<Interest>
 */
class InterestResource extends AbstractDatabaseResource
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly RateLimit $rateLimit,
        private readonly NotificationSyncer $notifications,
        private readonly Counts $counts,
        private readonly Builds $builds,
        private readonly Batch $batch,
        private readonly Settings $settings,
    ) {
    }

    public function type(): string
    {
        return 'callboard-interests';
    }

    public function model(): string
    {
        return Interest::class;
    }

    public function scope(Builder $query, OriginalContext $context): void
    {
        $query->whereVisibleTo($context->getActor());
    }

    public function endpoints(): array
    {
        return [
            Endpoint\Index::make()
                ->paginate(50, 100)
                ->defaultInclude(['user'])
                // Each request's post: its author decides who reads the note.
                ->eagerLoad(['post'])
                // The members' groups (staff see them) in one query, not one per member.
                ->eagerLoadWhenIncluded(['user' => ['user.groups']])
                ->defaultSort('createdAt'),
            Endpoint\Create::make()
                ->authenticated()
                ->defaultInclude(['user']),
            Endpoint\Update::make()
                ->authenticated()
                ->can('answer')
                ->defaultInclude(['user']),
            Endpoint\Delete::make()
                ->authenticated()
                ->can('delete'),
        ];
    }

    public function sorts(): array
    {
        return [SortColumn::make('createdAt')];
    }

    public function creating(object $model, OriginalContext $context): ?object
    {
        /** @var Interest $model */
        $actor = $context->getActor();
        $post = $model->post;

        if (! $post || ! $actor->can('request', $post)) {
            throw $this->invalid('post', 'cannot_request');
        }
        // Asked first, so the usual case is a clear answer rather than a database error (inside a
        // transaction, PostgreSQL also refuses every later statement after one). The unique key
        // still turns away the second of two requests sent at the same moment.
        if (Interest::query()->where('post_id', $post->id)->where('user_id', $actor->id)->exists()) {
            throw $this->invalid('post', 'already_requested');
        }
        // The admin's daily limit, and a burst cap a minute.
        if (! $actor->hasPermission(Settings::MODERATE) && ! $this->rateLimit->spend("callboard.interests.$actor->id", Settings::REQUESTS_PER_MINUTE, $this->settings->requestsPerDay())) {
            throw $this->invalid('message', 'too_many_requests');
        }
        // The skill they bring is one the post asks for, or none.
        if ($model->skill !== null && ! $post->skills()->where('callboard_skills.slug', Skill::slugFor($model->skill))->exists()) {
            $model->skill = null;
        }

        $model->user_id = (int) $actor->id;
        $model->status = Interest::PENDING;
        $model->created_at = Carbon::now();

        return $model;
    }

    /**
     * The unique key turns away a second request sent at the same moment as the first.
     *
     * @param Interest $model
     */
    protected function saveModel(Model $model, OriginalContext $context): void
    {
        try {
            $model->save();
        } catch (UniqueConstraintViolationException) {
            throw $this->invalid('post', 'already_requested');
        }
    }

    public function updating(object $model, OriginalContext $context): ?object
    {
        /** @var Interest $model */
        if ($model->isDirty('status')) {
            $model->answered_at = Carbon::now();
        }

        return $model;
    }

    public function created(object $model, OriginalContext $context): ?object
    {
        /** @var Interest $model */
        $this->counts->interests([$model->post_id]);
        if ($author = $model->post?->user) {
            $this->notifications->sync(new InterestBlueprint($model, $context->getActor()), [$author]);
        }

        return $model;
    }

    public function updated(object $model, OriginalContext $context): ?object
    {
        /** @var Interest $model */
        if ($model->wasChanged('status')) {
            $this->counts->interests([$model->post_id]);
            if ($model->user) {
                $this->notifications->sync(new AnsweredBlueprint($model, $context->getActor()), [$model->user]);
            }
        }

        return $model;
    }

    public function deleted(object $model, OriginalContext $context): void
    {
        /** @var Interest $model */
        Notification::query()->whereIn('type', Types::ABOUT_INTERESTS)->where('subject_id', $model->id)->delete();
        $this->counts->interests([$model->post_id]);
    }

    public function fields(): array
    {
        $reads = fn (Interest $i, Context $context) => $context->getActor()->can('read', $i);
        // Only on Callboard's own endpoints: a request that is a notification's subject (in the
        // notifications list) has no post loaded, and asking its policy would cost a query each.
        $own = fn (Interest $i, Context $context) => $context->listing(self::class) || $context->showing(self::class) || $context->creating(self::class) || $context->updating(self::class);

        return [
            Schema\Str::make('message')->nullable()->writableOnCreate()->maxLength(Interest::MAX_MESSAGE)
                ->visible(fn (Interest $i, Context $context) => $own($i, $context) && $reads($i, $context))
                ->set(fn (Interest $i, ?string $value) => $i->message = trim((string) $value) === '' ? null : trim((string) $value)),
            Schema\Str::make('skill')->nullable()->writableOnCreate()->maxLength(Skill::MAX_NAME)
                ->set(fn (Interest $i, ?string $value) => $i->skill = trim((string) $value) === '' ? null : Skill::clean((string) $value)),
            Schema\Str::make('status')
                // Answered once: going back and forth would send the member alert after alert.
                ->writable(fn (Interest $i, Context $context) => $i->exists && $i->status === Interest::PENDING && $context->getActor()->can('answer', $i))
                ->in([Interest::ACCEPTED, Interest::DECLINED]),
            Schema\DateTime::make('createdAt')->property('created_at'),
            Schema\DateTime::make('answeredAt')->property('answered_at')->nullable(),
            // Accepted members of a post that became a Garage build: their place on its team.
            Schema\Str::make('team')->nullable()
                ->visible(fn (Interest $i, Context $context) => $own($i, $context) && $i->status === Interest::ACCEPTED && $i->post?->garage_build_id && $reads($i, $context))
                ->get(fn (Interest $i, Context $context) => $this->batch->defer($context, 'team:'.$i->post->garage_build_id, $i->user_id, fn (array $ids) => $this->builds->team((int) $i->post->garage_build_id, $ids))),
            Schema\Boolean::make('canAnswer')->visible($own)->get(fn (Interest $i, Context $context) => $context->getActor()->can('answer', $i)),
            Schema\Boolean::make('canDelete')->visible($own)->get(fn (Interest $i, Context $context) => $context->getActor()->can('delete', $i)),

            Schema\Relationship\ToOne::make('user')
                ->type('users')
                ->includable(),
            Schema\Relationship\ToOne::make('post')
                ->type('callboard-posts')
                ->writableOnCreate()
                ->requiredOnCreate(),
        ];
    }

    private function invalid(string $field, string $key): ValidationException
    {
        return new ValidationException([$field => $this->translator->trans("ernestdefoe-callboard.api.$key")]);
    }
}
