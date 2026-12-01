<?php

namespace ErnestDefoe\Callboard\Integration;

use Flarum\User\User;
use Illuminate\Database\Query\Builder;

/**
 * Callboard's view of Garage builds. Without Garage this is the answer
 * everywhere: no build, no card, no team. GarageBuilds replaces it (bound by
 * GarageProvider inside Extend\Conditional) while Garage is enabled.
 */
class Builds
{
    /** A build the actor owns and can see: the only kind a post may link to. */
    public function ownedBy(int $buildId, User $actor): bool
    {
        return false;
    }

    /**
     * The builds the viewer may see, by id: their card on a post.
     *
     * @param list<int> $buildIds
     * @return array<int, array{id: int, slug: string, title: string, stage: string, published: bool}>
     */
    public function cards(array $buildIds, User $viewer): array
    {
        return [];
    }

    /**
     * Where each member stands on a build's team: 'accepted', 'pending', or absent.
     *
     * @param list<int> $userIds
     * @return array<int, string>
     */
    public function team(int $buildId, array $userIds): array
    {
        return [];
    }

    /** The ids of the builds a member owns or is on the team of, as a subquery; null without Garage. */
    public function featuring(User $user): ?Builder
    {
        return null;
    }
}
