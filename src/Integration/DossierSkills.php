<?php

namespace ErnestDefoe\Callboard\Integration;

use ErnestDefoe\Dossier\Skill;

/**
 * Dossier's approved skill catalogue, read (never written) through Dossier's own model:
 * the names whose slug starts with what was typed, slugged Dossier's way, so an index
 * lookup on its unique slug serves it.
 */
class DossierSkills extends SkillSuggestions
{
    public function matching(string $prefix, int $limit): array
    {
        $slug = Skill::slugFor($prefix);
        if ($slug === '') {
            return [];
        }

        return Skill::query()
            ->where('approved', true)
            ->where('slug', 'like', addcslashes($slug, '%_\\').'%')
            ->orderBy('name')
            ->limit($limit)
            ->pluck('name')
            ->map(fn ($name) => (string) $name)
            ->all();
    }
}
