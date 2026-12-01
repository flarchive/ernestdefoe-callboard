<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use ErnestDefoe\Callboard\Post;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;
use Illuminate\Database\Eloquent\Builder;

/**
 * `filter[state]=active` (open or in discussion, not past its end: the board's
 * default), `ended` (filled, closed or past its end), or one status: `open`,
 * `discussing` (both only while not past the end), `filled`, `closed`, `expired`.
 */
class StateFilter extends ListFilter
{
    public const STATES = ['active', 'ended', 'open', 'discussing', 'filled', 'closed', 'expired'];

    public function getFilterKey(): string
    {
        return 'state';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $keys = $this->keys($value, self::STATES, 1);
        if (! $keys) {
            return;
        }

        $state->getQuery()->where(fn (Builder $q) => $this->apply($q, $keys[0]), null, null, $negate ? 'and not' : 'and');
    }

    /** @param Builder<Post> $q */
    private function apply(Builder $q, string $key): void
    {
        match ($key) {
            'active' => $q->active(),
            'ended' => $q->ended(),
            'open', 'discussing' => $q->active()->where('callboard_posts.status', $key),
            'expired' => $q->expired(),
            default => $q->where('callboard_posts.status', $key),
        };
    }
}
