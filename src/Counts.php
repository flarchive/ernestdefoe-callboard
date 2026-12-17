<?php

namespace ErnestDefoe\Callboard;

use Illuminate\Database\Query\Expression;

/**
 * The counters, worked out again from the rows (never incremented, so they
 * can't drift or go below zero on MySQL's unsigned columns).
 */
class Counts
{
    /**
     * Each post's "N interested": the requests that weren't declined. One grouped
     * count and one CASE update, however many posts.
     *
     * @param list<int> $postIds
     */
    public function interests(array $postIds): void
    {
        $postIds = $this->ids($postIds);
        if (! $postIds) {
            return;
        }

        $counts = Post::query()->whereIn('id', $postIds)
            ->withCount(['interests' => fn ($q) => $q->where('status', '!=', Interest::DECLINED)])
            ->pluck('interests_count', 'id');

        // toBase(): a counter is not an edit, so updated_at stays.
        Post::query()->whereIn('id', $postIds)->toBase()->update(['interest_count' => $this->case($postIds, $counts->all())]);
    }

    /**
     * How many posts carry each skill, hidden posts left out (a moderator hid them, so their
     * skills aren't suggested to anyone): one grouped count, one CASE update. A skill no post
     * carries at all any more is removed.
     *
     * @param list<int> $skillIds
     */
    public function skills(array $skillIds): void
    {
        $skillIds = $this->ids($skillIds);
        if (! $skillIds) {
            return;
        }

        $counts = Skill::query()->whereIn('id', $skillIds)
            ->withCount(['posts' => fn ($q) => $q->whereNull('callboard_posts.hidden_at')])
            ->pluck('posts_count', 'id');

        Skill::query()->whereIn('id', $skillIds)->update(['use_count' => $this->case($skillIds, $counts->all())]);
        Skill::query()->whereIn('id', $skillIds)->whereDoesntHave('posts')->delete();
    }

    /**
     * @param array<mixed> $ids
     * @return list<int>
     */
    private function ids(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    /**
     * `CASE id WHEN 3 THEN 5 … ELSE 0 END`: the ids and counts are integers, so they are
     * written into the SQL; the column name goes through the grammar (prefix-safe).
     *
     * @param list<int> $ids
     * @param array<int|string, mixed> $counts
     */
    private function case(array $ids, array $counts): Expression
    {
        $sql = 'CASE '.Post::query()->toBase()->getGrammar()->wrap('id');
        foreach ($ids as $id) {
            $sql .= ' WHEN '.$id.' THEN '.(int) ($counts[$id] ?? 0);
        }

        return new Expression($sql.' ELSE 0 END');
    }
}
