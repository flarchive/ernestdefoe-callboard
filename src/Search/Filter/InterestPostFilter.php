<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;

/** `filter[post]=12`: the requests on one post (those the viewer may see). */
class InterestPostFilter extends ListFilter
{
    public function getFilterKey(): string
    {
        return 'post';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $state->getQuery()->where('callboard_interests.post_id', $negate ? '!=' : '=', $this->asInt($value));
    }
}
