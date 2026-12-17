<?php

namespace ErnestDefoe\Callboard\Http;

use ErnestDefoe\Callboard\Post;
use Flarum\Frontend\Document;
use Flarum\Http\RequestUtil;
use Flarum\Http\UrlGenerator;
use Flarum\Locale\TranslatorInterface;
use Illuminate\Support\Arr;
use Psr\Http\Message\ServerRequestInterface;

/**
 * /callboard and /callboard/{id}-{slug} as the server sends them: a title, a
 * canonical URL and, for a post the visitor may see, its summary for link
 * previews. One query, on these pages only. Never the details or requests.
 */
class BoardPageContent
{
    public function __construct(private readonly UrlGenerator $url, private readonly TranslatorInterface $translator)
    {
    }

    public function __invoke(Document $document, ServerRequestInterface $request): Document
    {
        $id = (int) Arr::get($request->getAttribute('routeParameters', []), 'id', 0);
        $post = $id > 0 ? Post::query()->whereVisibleTo(RequestUtil::getActor($request))->find($id) : null;

        if (! $post) {
            $document->title = (string) $this->translator->trans('ernestdefoe-callboard.forum.board.title');
            $document->canonicalUrl = $this->url->to('forum')->route('callboard');

            return $document;
        }

        $url = $this->url->to('forum')->route('callboard.post', ['id' => $post->id.'-'.$post->slug]);
        $document->title = $post->title;
        $document->canonicalUrl = $url;
        $document->meta['description'] = $post->summary;
        $document->head[] = '<meta property="og:type" content="article">';
        $document->head[] = '<meta property="og:title" content="'.e($post->title).'">';
        $document->head[] = '<meta property="og:url" content="'.e($url).'">';
        $document->head[] = '<meta property="og:description" content="'.e($post->summary).'">';

        return $document;
    }
}
