<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use ErnestDefoe\Callboard\Post;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;

/** `filter[type]=specialist,project`: posts of any of these types. */
class TypeFilter extends ListFilter
{
    public function getFilterKey(): string
    {
        return 'type';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $state->getQuery()->whereIn('callboard_posts.type', $this->keys($value, Post::TYPES), 'and', $negate);
    }
}
