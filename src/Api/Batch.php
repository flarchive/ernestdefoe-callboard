<?php

namespace ErnestDefoe\Callboard\Api;

use Closure;
use Flarum\Api\Context;
use Psr\Http\Message\ServerRequestInterface;
use WeakMap;

/**
 * Values that need a query, loaded once for every post on the page: each getter
 * queues its id and returns a deferred value; the first one resolved runs the
 * loader with every queued id. The map is keyed by the request (entries go with
 * it), and Batch is one instance for the whole app (CallboardServiceProvider), so
 * every resource and field on a request shares one batch.
 */
final class Batch
{
    /** @var WeakMap<ServerRequestInterface, array<string, array{queued: array<int, true>, values: array<int, mixed>}>> */
    private WeakMap $byRequest;

    public function __construct()
    {
        $this->byRequest = new WeakMap();
    }

    /**
     * @param Closure(list<int>): array<int, mixed> $loader the values found, by id
     */
    public function defer(Context $context, string $kind, int $id, Closure $loader, mixed $missing = null): Closure
    {
        $request = $context->request;
        $state = $this->byRequest[$request] ?? [];
        $state[$kind] ??= ['queued' => [], 'values' => []];
        if (! array_key_exists($id, $state[$kind]['values'])) {
            $state[$kind]['queued'][$id] = true;
        }
        $this->byRequest[$request] = $state;

        return function () use ($request, $kind, $id, $loader, $missing) {
            $state = $this->byRequest[$request];
            $ids = array_keys($state[$kind]['queued']);
            if ($ids) {
                $found = $loader($ids);
                foreach ($ids as $queued) {
                    $state[$kind]['values'][$queued] = $found[$queued] ?? $missing;
                }
                $state[$kind]['queued'] = [];
                $this->byRequest[$request] = $state;
            }

            return $state[$kind]['values'][$id] ?? $missing;
        };
    }

    /** After a write: what this request answers for the id from now on. */
    public function set(Context $context, string $kind, int $id, mixed $value): void
    {
        $state = $this->byRequest[$context->request] ?? [];
        $state[$kind] ??= ['queued' => [], 'values' => []];
        $state[$kind]['values'][$id] = $value;
        unset($state[$kind]['queued'][$id]);
        $this->byRequest[$context->request] = $state;
    }
}
