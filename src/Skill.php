<?php

namespace ErnestDefoe\Callboard;

use Flarum\Database\AbstractModel;

/**
 * A skill or technology tag. Members type them freely; one skill per slug, so
 * "Python", "python " and "PYTHON" are one. `use_count` counts the posts that
 * carry it, for the autocomplete's order.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property int $use_count
 */
class Skill extends AbstractModel
{
    public const MAX_NAME = 40;

    protected $table = 'callboard_skills';

    public $timestamps = false;

    protected $casts = ['use_count' => 'integer'];

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsToMany<Post, $this> */
    public function posts(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'callboard_post_skill', 'skill_id', 'post_id');
    }

    /** A typed name tidied: spaces collapsed, cut to the column's length. */
    public static function clean(string $name): string
    {
        return mb_substr(trim((string) preg_replace('/\s+/u', ' ', $name)), 0, self::MAX_NAME);
    }

    /**
     * The key a name is matched by: lower case, letters and digits kept in any script,
     * "+", "#" and "." kept so "C++", "C#" and "Node.js" stay apart from "C" and "Node".
     */
    public static function slugFor(string $name): string
    {
        $slug = mb_strtolower((string) preg_replace('/[^\p{L}\p{N}+#.]+/u', '-', $name));

        return mb_substr(trim($slug, '-.'), 0, self::MAX_NAME);
    }
}
