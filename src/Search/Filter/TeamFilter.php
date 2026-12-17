<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use ErnestDefoe\Callboard\Integration\Builds;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;
use Flarum\User\User;
use Flarum\User\UserRepository;

/**
 * `filter[team]=username`: other members' posts that became a Garage build this
 * member is on the team of (Garage's `featuring()`). Nothing without Garage.
 */
class TeamFilter extends ListFilter
{
    public function __construct(private readonly UserRepository $users, private readonly Builds $builds)
    {
    }

    public function getFilterKey(): string
    {
        return 'team';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $id = (int) $this->users->getIdForUsername($this->asString($value), $state->getActor());
        $user = $id ? User::query()->find($id) : null;
        $featuring = $user ? $this->builds->featuring($user) : null;

        if (! $user || ! $featuring) {
            $state->getQuery()->whereIn('callboard_posts.id', []);

            return;
        }

        $state->getQuery()->where('callboard_posts.user_id', '!=', $id)->whereIn('callboard_posts.garage_build_id', $featuring, 'and', $negate);
    }
}
