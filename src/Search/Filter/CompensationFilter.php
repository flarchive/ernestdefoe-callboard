<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use ErnestDefoe\Callboard\Post;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;

/** `filter[compensation]=paid` or `volunteer`. */
class CompensationFilter extends ListFilter
{
    public function getFilterKey(): string
    {
        return 'compensation';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $state->getQuery()->whereIn('callboard_posts.compensation', $this->keys($value, Post::COMPENSATIONS), 'and', $negate);
    }
}
