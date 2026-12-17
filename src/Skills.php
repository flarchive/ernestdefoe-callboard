<?php

namespace ErnestDefoe\Callboard;

/**
 * A post's skill tags: typed names tidied, matched to existing skills by slug
 * (made when new), the post's set written, and the counts worked out again for
 * every skill that was added or dropped.
 */
class Skills
{
    public function __construct(private readonly Counts $counts)
    {
    }

    /**
     * Names as typed: tidied, one per slug, at most Post::MAX_SKILLS.
     *
     * @param array<mixed> $names
     * @return list<string>
     */
    public function clean(array $names): array
    {
        $kept = [];
        foreach ($names as $name) {
            $name = is_string($name) ? Skill::clean($name) : '';
            $slug = Skill::slugFor($name);
            if ($slug !== '' && ! isset($kept[$slug])) {
                $kept[$slug] = $name;
            }
        }

        return array_values(array_slice($kept, 0, Post::MAX_SKILLS));
    }

    /** @param list<string> $names */
    public function sync(Post $post, array $names): void
    {
        $bySlug = [];
        foreach ($names as $name) {
            $bySlug[Skill::slugFor($name)] = $name;
        }

        // Two queries however many skills: the existing ones, then the new ones in one insert.
        $existing = $bySlug ? Skill::query()->whereIn('slug', array_keys($bySlug))->pluck('id', 'slug')->all() : [];
        $new = array_diff_key($bySlug, $existing);
        if ($new) {
            Skill::query()->insertOrIgnore(array_map(fn ($slug, $name) => ['name' => $name, 'slug' => $slug, 'use_count' => 0], array_keys($new), $new));
            $existing += Skill::query()->whereIn('slug', array_keys($new))->pluck('id', 'slug')->all();
        }

        $before = $post->skills()->pluck('callboard_skills.id')->map(fn ($id) => (int) $id)->all();
        $after = array_map('intval', array_values($existing));
        $post->skills()->sync($after);
        $post->unsetRelation('skills');

        $this->counts->skills([...array_diff($before, $after), ...array_diff($after, $before)]);
    }
}
