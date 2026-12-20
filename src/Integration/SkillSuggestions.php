<?php

namespace ErnestDefoe\Callboard\Integration;

/**
 * Skill names to suggest besides Callboard's own: none without Dossier.
 * DossierSkills replaces it while Dossier is enabled.
 */
class SkillSuggestions
{
    /** @return list<string> */
    public function matching(string $prefix, int $limit): array
    {
        return [];
    }
}
