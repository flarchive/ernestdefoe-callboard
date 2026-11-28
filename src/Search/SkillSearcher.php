<?php

namespace ErnestDefoe\Callboard\Search;

use ErnestDefoe\Callboard\Settings;
use ErnestDefoe\Callboard\Skill;
use Flarum\Search\Database\AbstractSearcher;
use Flarum\User\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Members get the skills on at least one post anyone may see (a skill only hidden posts carry
 * isn't suggested); moderators and admins get every skill, so they can tidy up the rest.
 */
class SkillSearcher extends AbstractSearcher
{
    /** @return Builder<Skill> */
    public function getQuery(User $actor): Builder
    {
        $query = Skill::query()->select('callboard_skills.*');

        return $actor->hasPermission(Settings::MODERATE) ? $query : $query->where('callboard_skills.use_count', '>', 0);
    }
}
