<?php

namespace ErnestDefoe\Callboard\Search;

use ErnestDefoe\Callboard\Api\EndingSort;
use ErnestDefoe\Callboard\Post;
use Flarum\Search\Database\AbstractSearcher;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

class PostSearcher extends AbstractSearcher
{
    /** `sort=ending` isn't a column: posts that end soonest first, those with no end last. */
    protected function applySort(DatabaseSearchState $state, ?array $sort = null, bool $sortIsDefault = false): void
    {
        if (! $sortIsDefault && is_array($sort) && isset($sort['ending'])) {
            EndingSort::order($state->getQuery(), (string) $sort['ending']);

            return;
        }

        parent::applySort($state, $sort, $sortIsDefault);
    }

    /** @return Builder<Post> */
    public function getQuery(User $actor): Builder
    {
        return Post::query()->select('callboard_posts.*')->whereVisibleTo($actor);
    }
}
