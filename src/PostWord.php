<?php

namespace ErnestDefoe\Callboard;

use Flarum\Database\AbstractModel;

/**
 * One word of a post (title, summary, skills), lower case, for search: a typed
 * word is matched against the start of these words, which an index serves.
 *
 * @property int $post_id
 * @property string $word
 */
class PostWord extends AbstractModel
{
    public const MAX_WORDS = 80;

    public const MAX_LENGTH = 30;

    protected $table = 'callboard_post_words';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'post_id';

    protected $casts = ['post_id' => 'integer'];

    /**
     * The words a text is searched by: letters and digits in any script, plus "+", "#" and
     * "." inside a word (C++, C#, Node.js), lower case, two characters or more.
     *
     * @return list<string>
     */
    public static function split(string $text): array
    {
        preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}+#.]*[\p{L}\p{N}+#]/u', mb_strtolower($text), $matches);

        $words = [];
        foreach ($matches[0] as $word) {
            $words[mb_substr($word, 0, self::MAX_LENGTH)] = true;
        }

        return array_slice(array_keys($words), 0, self::MAX_WORDS);
    }

    /** A post's words written again from its title, summary and skills. */
    public static function index(Post $post): void
    {
        self::indexMany([$post]);
    }

    /**
     * Several posts' words written again: one delete and one insert for all of them.
     *
     * @param iterable<Post> $posts
     */
    public static function indexMany(iterable $posts): void
    {
        $ids = [];
        $rows = [];
        foreach ($posts as $post) {
            $ids[] = $post->id;
            $skills = $post->relationLoaded('skills') ? $post->skills->pluck('name')->implode(' ') : '';
            foreach (self::split($post->title.' '.$post->summary.' '.$skills) as $word) {
                $rows[] = ['post_id' => $post->id, 'word' => $word];
            }
        }

        if ($ids) {
            self::query()->whereIn('post_id', $ids)->delete();
        }
        // insertOrIgnore: MySQL's collation counts "resume" and "résumé" as one word, and the
        // key (post, word) would turn the second away with an error.
        foreach (array_chunk($rows, 500) as $chunk) {
            self::query()->insertOrIgnore($chunk);
        }
    }
}
