<?php

namespace ErnestDefoe\Callboard;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;
use Flarum\Database\ScopeVisibilityTrait;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A collaboration call on the board: a type (what kind of call), an optional
 * compensation (paid or volunteer), skills, a status and an optional end date.
 *
 * A post is "active" while it is open or in discussion and has not passed its
 * end date. The end is worked out when the board is read, so no job is needed
 * to take expired posts down.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string $slug
 * @property string $summary
 * @property string|null $details
 * @property string $type
 * @property string|null $compensation
 * @property string $status
 * @property string|null $color
 * @property Carbon|null $expires_at
 * @property Carbon|null $expiry_notified_at
 * @property int|null $discussion_id
 * @property int|null $garage_build_id
 * @property int $interest_count
 * @property Carbon|null $hidden_at
 * @property Carbon|null $last_activity_at
 * @property Carbon $created_at
 * @property Carbon|null $updated_at
 * @property User|null $user
 * @property \Illuminate\Database\Eloquent\Collection<int, Skill> $skills
 */
class Post extends AbstractModel
{
    use ScopeVisibilityTrait;

    public const TYPES = ['looking', 'offering', 'specialist', 'project'];

    public const COMPENSATIONS = ['paid', 'volunteer'];

    public const OPEN = 'open';

    public const DISCUSSING = 'discussing';

    public const FILLED = 'filled';

    public const CLOSED = 'closed';

    public const STATUSES = [self::OPEN, self::DISCUSSING, self::FILLED, self::CLOSED];

    /** The statuses a post takes interest in (while it hasn't ended). */
    public const ACTIVE = [self::OPEN, self::DISCUSSING];

    public const MAX_SKILLS = 8;

    public const MAX_DETAILS = 5000;

    /** The colours a note may have: the type's own when none is picked. */
    public const COLORS = ['yellow', 'green', 'blue', 'pink', 'lavender'];

    public const TYPE_COLORS = ['looking' => 'yellow', 'offering' => 'green', 'specialist' => 'blue', 'project' => 'pink'];

    protected $table = 'callboard_posts';

    public $timestamps = true;

    protected $casts = [
        'user_id' => 'integer',
        'discussion_id' => 'integer',
        'garage_build_id' => 'integer',
        'interest_count' => 'integer',
        'expires_at' => 'datetime',
        'expiry_notified_at' => 'datetime',
        'hidden_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'callboard_post_skill', 'post_id', 'skill_id')->orderBy('callboard_skills.name');
    }

    /** @return HasMany<Interest, $this> */
    public function interests(): HasMany
    {
        return $this->hasMany(Interest::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /** Open or in discussion, and not past its end. */
    public function isActive(): bool
    {
        return in_array($this->status, self::ACTIVE, true) && ! $this->isExpired();
    }

    /** What the board shows: the status, or "expired" for an active post past its end. */
    public function state(): string
    {
        return in_array($this->status, self::ACTIVE, true) && $this->isExpired() ? 'expired' : $this->status;
    }

    /** The note's colour: the one picked, or its type's. */
    public function noteColor(): string
    {
        return in_array($this->color, self::COLORS, true) ? (string) $this->color : self::TYPE_COLORS[$this->type] ?? 'yellow';
    }

    /**
     * @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('callboard_posts.status', self::ACTIVE)
            ->where(fn (Builder $q) => $q->whereNull('callboard_posts.expires_at')->orWhere('callboard_posts.expires_at', '>', Carbon::now()));
    }

    /**
     * Past its end date while still open or in discussion.
     *
     * @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereIn('callboard_posts.status', self::ACTIVE)->where('callboard_posts.expires_at', '<=', Carbon::now());
    }

    /**
     * Ended: filled, closed, or past its end date.
     *
     * @param Builder<self> $query
     * @return Builder<self>
     */
    public function scopeEnded(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNotIn('callboard_posts.status', self::ACTIVE)
            ->orWhere('callboard_posts.expires_at', '<=', Carbon::now()));
    }

    /**
     * Posts gone, with their skills, search words and requests. Said outright rather than left
     * to the foreign keys: SQLite forums don't enforce them.
     *
     * @param list<int> $ids
     */
    public static function forget(array $ids): void
    {
        if (! $ids) {
            return;
        }

        Interest::query()->whereIn('post_id', $ids)->delete();
        PostWord::query()->whereIn('post_id', $ids)->delete();
        self::query()->toBase()->newQuery()->from('callboard_post_skill')->whereIn('post_id', $ids)->delete();
        self::query()->whereIn('id', $ids)->delete();
    }
}
