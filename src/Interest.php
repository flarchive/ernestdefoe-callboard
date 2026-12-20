<?php

namespace ErnestDefoe\Callboard;

use Carbon\Carbon;
use Flarum\Database\AbstractModel;
use Flarum\Database\ScopeVisibilityTrait;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * "I'm interested": a member's request to collaborate on a post, with the
 * skill they bring and a short note. The post's author accepts or declines.
 * The note is only ever seen by the author, the member and moderators.
 *
 * @property int $id
 * @property int $post_id
 * @property int $user_id
 * @property string|null $skill
 * @property string|null $message
 * @property string $status
 * @property Carbon $created_at
 * @property Carbon|null $answered_at
 * @property Post|null $post
 * @property User|null $user
 */
class Interest extends AbstractModel
{
    use ScopeVisibilityTrait;

    public const PENDING = 'pending';

    public const ACCEPTED = 'accepted';

    public const DECLINED = 'declined';

    public const MAX_MESSAGE = 1000;

    protected $table = 'callboard_interests';

    public $timestamps = false;

    protected $casts = [
        'post_id' => 'integer',
        'user_id' => 'integer',
        'created_at' => 'datetime',
        'answered_at' => 'datetime',
    ];

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
