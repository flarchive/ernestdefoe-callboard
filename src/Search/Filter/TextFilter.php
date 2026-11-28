<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use ErnestDefoe\Callboard\PostWord;
use Flarum\Search\Database\DatabaseSearchState;
use Flarum\Search\SearchState;

/**
 * `filter[q]=python backend`: posts with a word starting with each typed word
 * (title, summary and skills). Matched against the indexed words table with a
 * prefix LIKE, which the index serves: never a leading wildcard. Typed LIKE
 * wildcards are matched literally.
 */
class TextFilter extends ListFilter
{
    public function getFilterKey(): string
    {
        return 'q';
    }

    public function filter(SearchState $state, string|array $value, bool $negate): void
    {
        /** @var DatabaseSearchState $state */
        $words = array_slice(PostWord::split(mb_substr($this->asString($value), 0, 100)), 0, 6);
        // Nothing searchable typed (only punctuation, say): nothing matches.
        if (! $words) {
            if (! $negate) {
                $state->getQuery()->whereIn('callboard_posts.id', []);
            }

            return;
        }

        foreach ($words as $word) {
            $state->getQuery()->whereIn('callboard_posts.id', fn ($q) => $q->select('post_id')->from('callboard_post_words')
                ->where('word', 'like', addcslashes($word, '%_\\').'%'), 'and', $negate);
        }
    }
}
