<?php

namespace ErnestDefoe\Callboard\Integration;

use ErnestDefoe\Garage\Build;
use ErnestDefoe\Garage\Member;
use Flarum\User\User;
use Illuminate\Database\Query\Builder;

/**
 * Garage 1.3's public contract, read: `Build::whereVisibleTo`, `Build::featuring()`
 * and `Member`. Callboard never writes Garage's tables: builds and team invites
 * are made through Garage's own API, so its rules apply.
 */
class GarageBuilds extends Builds
{
    public function ownedBy(int $buildId, User $actor): bool
    {
        return ! $actor->isGuest() && Build::query()->whereVisibleTo($actor)->whereKey($buildId)->where('garage_builds.user_id', $actor->id)->exists();
    }

    public function cards(array $buildIds, User $viewer): array
    {
        if (! $buildIds) {
            return [];
        }

        $cards = [];
        foreach (Build::query()->whereVisibleTo($viewer)->whereIn('garage_builds.id', $buildIds)->get(['garage_builds.id', 'slug', 'title', 'stage', 'published_at']) as $build) {
            $cards[$build->id] = ['id' => $build->id, 'slug' => $build->slug, 'title' => $build->title, 'stage' => $build->stage, 'published' => $build->published_at !== null];
        }

        return $cards;
    }

    public function team(int $buildId, array $userIds): array
    {
        if (! $userIds) {
            return [];
        }

        return Member::query()->where('build_id', $buildId)->whereIn('user_id', $userIds)->pluck('status', 'user_id')->all();
    }

    public function featuring(User $user): ?Builder
    {
        return Build::query()->featuring($user)->select('garage_builds.id')->toBase();
    }
}
