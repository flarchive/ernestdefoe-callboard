<?php

namespace ErnestDefoe\Callboard\Notification;

/** Callboard's notification types, by what their subject is (for clean-up when it goes). */
final class Types
{
    /** Subject: an Interest. */
    public const ABOUT_INTERESTS = ['callboardInterest', 'callboardAnswered'];

    /** Subject: a Post. */
    public const ABOUT_POSTS = ['callboardExpiring'];
}
