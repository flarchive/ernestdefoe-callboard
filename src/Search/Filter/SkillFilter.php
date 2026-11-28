<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use ErnestDefoe\Callboard\Skill;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;

/** `filter[skill]=python,ui-ux`: posts that ask for any of these skills (by slug). */
class SkillFilter extends ListFilter
{
    public function getFilterKey(): string
    {
        return 'skill';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $slugs = array_map(fn (string $s) => Skill::slugFor($s), $this->keys($value, null, 8));

        $state->getQuery()->whereIn('callboard_posts.id', fn ($q) => $q->select('callboard_post_skill.post_id')->from('callboard_post_skill')
            ->join('callboard_skills', 'callboard_skills.id', '=', 'callboard_post_skill.skill_id')
            ->whereIn('callboard_skills.slug', $slugs), 'and', $negate);
    }
}
