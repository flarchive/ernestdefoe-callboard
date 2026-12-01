<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use ErnestDefoe\Callboard\Skill;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;

/** `filter[q]=pyt`: skills whose slug starts with what was typed (the unique slug index serves it). */
class SkillPrefixFilter extends ListFilter
{
    public function getFilterKey(): string
    {
        return 'q';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $slug = Skill::slugFor($this->asString($value));

        $state->getQuery()->where('callboard_skills.slug', $negate ? 'not like' : 'like', addcslashes($slug, '%_\\').'%');
    }
}
