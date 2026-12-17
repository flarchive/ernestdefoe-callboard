<?php

namespace ErnestDefoe\Callboard\Api;

use Illuminate\Database\Eloquent\Builder;
use Tobyz\JsonApiServer\Context;
use Tobyz\JsonApiServer\Schema\Sort;

/**
 * `sort=ending`: the posts that end soonest first, posts with no end date last
 * (databases disagree on where NULLs sort, so it is said outright). `-ending`
 * turns both around.
 */
class EndingSort extends Sort
{
    public static function make(string $name): static
    {
        return new static($name);
    }

    public function apply(object $query, string $direction, Context $context): void
    {
        /** @var Builder<\ErnestDefoe\Callboard\Post> $query */
        self::order($query, $direction);
    }

    /**
     * Also used by the board's searcher, which orders by column names otherwise.
     *
     * @param Builder<\ErnestDefoe\Callboard\Post> $query
     */
    public static function order(Builder $query, string $direction): void
    {
        $direction = $direction === 'desc' ? 'desc' : 'asc';
        $column = $query->getQuery()->getGrammar()->wrap('callboard_posts.expires_at');

        // NULLs sort first on MySQL/SQLite and last on PostgreSQL: the CASE puts them last everywhere.
        $query->orderByRaw("CASE WHEN $column IS NULL THEN 1 ELSE 0 END ".$direction)
            ->orderBy('callboard_posts.expires_at', $direction);
    }
}
