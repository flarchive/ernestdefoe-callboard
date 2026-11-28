<?php

namespace ErnestDefoe\Callboard\Integration;

use Flarum\Foundation\AbstractServiceProvider;

/** Registered only while Dossier is enabled (extend.php, Extend\Conditional). */
class DossierProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(SkillSuggestions::class, DossierSkills::class);
    }
}
