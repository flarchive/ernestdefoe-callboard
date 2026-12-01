<?php

namespace ErnestDefoe\Callboard;

use ErnestDefoe\Callboard\Api\Batch;
use Flarum\Foundation\AbstractServiceProvider;

/** One Batch for the whole app: every resource and field on a request shares its batch. */
class CallboardServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(Batch::class);
    }
}
