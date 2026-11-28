<?php

namespace ErnestDefoe\Callboard\Gdpr;

use ErnestDefoe\Callboard\Counts;
use ErnestDefoe\Callboard\Erasure;
use ErnestDefoe\Callboard\Interest;
use ErnestDefoe\Callboard\Post;
use Flarum\Gdpr\Data\Type;

/**
 * A member's posts and requests in their data export, and all of it gone on
 * erasure (anonymizing too: a collaboration call is the member's own words
 * about themselves). Registered only when flarum/gdpr is enabled.
 */
class CallboardData extends Type
{
    public static function exportDescription(): string
    {
        return self::staticTranslator()->trans('ernestdefoe-callboard.lib.gdpr.export');
    }

    public static function anonymizeDescription(): string
    {
        return self::deleteDescription();
    }

    public static function deleteDescription(): string
    {
        return self::staticTranslator()->trans('ernestdefoe-callboard.lib.gdpr.delete');
    }

    public function export(): ?array
    {
        $posts = Post::query()->with('skills')->where('user_id', $this->user->id)->orderBy('id')->get();
        $requests = Interest::query()->with('post:id,title')->where('user_id', $this->user->id)->orderBy('id')->get();

        $export = [];
        if ($posts->isNotEmpty()) {
            $export[] = ['callboard/posts.json' => $this->encodeForExport($posts->map(fn (Post $p) => [
                ...$p->only(['title', 'summary', 'details', 'type', 'compensation', 'status', 'expires_at', 'created_at', 'updated_at']),
                'skills' => $p->skills->pluck('name')->all(),
            ])->all())];
        }
        if ($requests->isNotEmpty()) {
            $export[] = ['callboard/requests.json' => $this->encodeForExport($requests->map(fn (Interest $i) => [
                'post' => $i->post?->title,
                ...$i->only(['skill', 'message', 'status', 'created_at', 'answered_at']),
            ])->all())];
        }

        return $export;
    }

    public function anonymize(): void
    {
        $this->delete();
    }

    /*
     * flarum/gdpr builds its data types with `new` and a fixed argument list, so nothing can
     * be injected here. Erasure and Counts need no services, so they are made here too.
     */
    public function delete(): void
    {
        (new Erasure(new Counts()))->forget($this->user);
    }
}
