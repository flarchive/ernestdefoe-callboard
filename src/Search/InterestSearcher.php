<?php

namespace ErnestDefoe\Callboard\Search;

use ErnestDefoe\Callboard\Interest;
use Flarum\Search\Database\AbstractSearcher;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

class InterestSearcher extends AbstractSearcher
{
    /** @return Builder<Interest> */
    public function getQuery(User $actor): Builder
    {
        return Interest::query()->select('callboard_interests.*')->whereVisibleTo($actor);
    }
}
