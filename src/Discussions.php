<?php

namespace ErnestDefoe\Callboard;

use Flarum\Api\JsonApi;
use Flarum\Api\Resource\DiscussionResource;
use Flarum\Discussion\Discussion;
use Flarum\Foundation\ValidationException;
use Flarum\Http\UrlGenerator;
use Flarum\Locale\TranslatorInterface;
use Flarum\User\User;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Psr\Http\Message\ServerRequestInterface;

/**
 * A post's comments live in a real discussion, started through core's own
 * endpoint as the author, so the tags extension's rules and per-tag permissions
 * apply as they do in the composer. It goes in the admin's tag; the post links
 * to it and the discussion's first post links back.
 */
class Discussions
{
    public function __construct(
        private readonly JsonApi $api,
        private readonly DiscussionRules $rules,
        private readonly Features $features,
        private readonly Settings $settings,
        private readonly UrlGenerator $url,
        private readonly TranslatorInterface $translator,
        private readonly Repository $cache,
    ) {
    }

    public function start(Post $post, User $actor, ServerRequestInterface $request): Discussion
    {
        // One start per post at a time: a second click is told to wait, it never waits.
        $store = $this->cache->getStore();
        if (! $store instanceof LockProvider) {
            return $this->create($post->refresh(), $actor, $request);
        }

        $lock = $store->lock('callboard.discussion.'.$post->id, 30);
        if (! $lock->get()) {
            throw $this->refuse('busy');
        }

        try {
            return $this->create($post->refresh(), $actor, $request);
        } finally {
            $lock->release();
        }
    }

    private function create(Post $post, User $actor, ServerRequestInterface $request): Discussion
    {
        if ($post->discussion_id && Discussion::query()->whereKey($post->discussion_id)->exists()) {
            throw $this->refuse('already');
        }
        if (! $this->rules->possible($actor)) {
            throw $this->refuse($actor->can('startDiscussion') ? 'needs_tag' : 'cannot');
        }

        $link = $this->url->to('forum')->route('callboard.post', ['id' => $post->id.'-'.$post->slug]);
        $content = trim($post->summary."\n\n".$this->translator->trans('ernestdefoe-callboard.lib.discussion_footer', ['{url}' => $link]));

        $data = ['attributes' => ['title' => $post->title, 'content' => $content]];
        if ($this->features->tags && ($tag = $this->settings->discussionTag())) {
            $data['relationships']['tags']['data'] = [['type' => 'tags', 'id' => (string) $tag]];
        }

        /** @var Discussion $discussion */
        $discussion = $this->api->forResource(DiscussionResource::class)
            ->forEndpoint('create')
            // process() merges the base request's body into ours: start from an empty one.
            ->withRequest($request->withParsedBody([])->withQueryParams([]))
            ->process(['data' => $data], [], ['actor' => $actor]);

        $post->discussion_id = $discussion->id;
        $post->save();

        return $discussion;
    }

    private function refuse(string $key): ValidationException
    {
        return new ValidationException(['startDiscussion' => $this->translator->trans("ernestdefoe-callboard.lib.discussion.$key")]);
    }
}
