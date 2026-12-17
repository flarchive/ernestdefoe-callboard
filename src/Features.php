<?php

namespace ErnestDefoe\Callboard;

/**
 * Which optional extensions Callboard works with on this forum. Every flag is
 * off until extend.php switches it on inside Extend\Conditional, while that
 * extension is enabled (Extend\Feature): code that branches on another
 * extension reads a flag instead of asking the extension manager.
 */
class Features
{
    /** flarum/tags: linked discussions go in the admin's tag. */
    public bool $tags = false;

    /** flarum/messages: "Message them" once a request is accepted. */
    public bool $messages = false;

    /** ernestdefoe/garage: "Turn into a Garage team build". */
    public bool $garage = false;

    /** ernestdefoe/corkboard: "Add to a Corkboard board" (through the linked discussion). */
    public bool $corkboard = false;
}
