<?php

namespace ErnestDefoe\Callboard\Integration;

use Flarum\Foundation\AbstractServiceProvider;

/** Registered only while Garage is enabled (extend.php, Extend\Conditional). */
class GarageProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(Builds::class, GarageBuilds::class);
    }
}
