<?php

namespace ErnestDefoe\Callboard\Search\Filter;

use Flarum\Search\Filter\FilterInterface;
use Flarum\Search\ValidateFilterTrait;

/**
 * A filter whose value is one key or a comma-separated list of them, checked
 * against the keys it knows.
 *
 * @implements FilterInterface<\Flarum\Search\Database\DatabaseSearchState>
 */
abstract class ListFilter implements FilterInterface
{
    use ValidateFilterTrait;

    /**
     * @param string|array<mixed> $value
     * @param list<string>|null $known
     * @return list<string>
     */
    protected function keys(string|array $value, ?array $known = null, int $max = 10): array
    {
        $keys = array_slice(array_filter(array_map('trim', explode(',', is_array($value) ? implode(',', array_filter($value, 'is_string')) : $value))), 0, $max);

        return array_values($known === null ? $keys : array_intersect($keys, $known));
    }
}
