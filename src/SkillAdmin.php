<?php

namespace ErnestDefoe\Callboard;

use Flarum\Foundation\ValidationException;
use Flarum\Locale\TranslatorInterface;
use WeakMap;

/**
 * The admin's skill list: renaming a skill (into a name another skill has:
 * the two are merged), deleting one, and the posts' search words written again
 * after either.
 */
class SkillAdmin
{
    /** @var WeakMap<Skill, list<int>> The posts that carried a skill, read before it changes. */
    private WeakMap $posts;

    public function __construct(private readonly Counts $counts, private readonly TranslatorInterface $translator)
    {
        $this->posts = new WeakMap();
    }

    /** The renamed skill, or the existing skill it was merged into. */
    public function rename(Skill $skill): Skill
    {
        $slug = Skill::slugFor($skill->name);
        if ($slug === '') {
            throw new ValidationException(['name' => $this->translator->trans('ernestdefoe-callboard.api.skill_name')]);
        }

        $this->posts[$skill] = $this->postsOf($skill->id);
        $other = Skill::query()->where('slug', $slug)->whereKeyNot($skill->id)->first();
        if (! $other) {
            $skill->slug = $slug;

            return $skill;
        }

        // Merge: the other skill takes this one's posts, and this one goes.
        $pivot = Skill::query()->toBase()->newQuery()->from('callboard_post_skill');
        $pivot->insertOrIgnore(array_map(fn (int $post) => ['post_id' => $post, 'skill_id' => $other->id], $this->posts[$skill]));
        Skill::query()->whereKey($skill->id)->delete();
        $this->counts->skills([$other->id]);
        $this->posts[$other] = $this->posts[$skill];

        return $other;
    }

    public function reindex(Skill $skill): void
    {
        $this->index($this->posts[$skill] ?? []);
    }

    public function forgetting(Skill $skill): void
    {
        $this->posts[$skill] = $this->postsOf($skill->id);
    }

    public function forgotten(Skill $skill): void
    {
        $this->index($this->posts[$skill] ?? []);
    }

    /** @return list<int> */
    private function postsOf(int $skillId): array
    {
        return Skill::query()->toBase()->newQuery()->from('callboard_post_skill')->where('skill_id', $skillId)->pluck('post_id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * The posts' search words, written again (their skills changed). Paged: an admin
     * action on a popular skill may touch many posts.
     *
     * @param list<int> $postIds
     */
    private function index(array $postIds): void
    {
        foreach (array_chunk($postIds, 200) as $page) {
            PostWord::indexMany(Post::query()->with('skills')->whereIn('id', $page)->get());
        }
    }
}
