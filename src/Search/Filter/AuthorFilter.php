<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;
use Flarum\User\UserRepository;

/** `filter[author]=username`: one member's posts. */
class AuthorFilter extends ListFilter
{
    public function __construct(private readonly UserRepository $users)
    {
    }

    public function getFilterKey(): string
    {
        return 'author';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $id = $this->users->getIdForUsername($this->asString($value), $state->getActor());

        $state->getQuery()->where('callboard_posts.user_id', $negate ? '!=' : '=', (int) $id);
    }
}
