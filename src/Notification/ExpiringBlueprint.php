<?php

namespace ErnestDefoe\Callboard\Notification;

use ErnestDefoe\Callboard\Post;
use Flarum\Database\AbstractModel;
use Flarum\Locale\TranslatorInterface;
use Flarum\Notification\AlertableInterface;
use Flarum\Notification\Blueprint\BlueprintInterface;
use Flarum\Notification\MailableInterface;
use Flarum\User\User;

/** Your post ends in a few days: renew it or let it close. Sent once per end date. */
class ExpiringBlueprint implements BlueprintInterface, AlertableInterface, MailableInterface
{
    public function __construct(public Post $post)
    {
    }

    public function getFromUser(): ?User
    {
        return null;
    }

    public function getSubject(): ?AbstractModel
    {
        return $this->post;
    }

    public function getData(): mixed
    {
        // The end date makes each reminder its own alert: a renewed post's next one is new.
        return ['ends' => $this->post->expires_at?->toIso8601String()];
    }

    public static function getType(): string
    {
        return 'callboardExpiring';
    }

    public static function getSubjectModel(): string
    {
        return Post::class;
    }

    public function getEmailViews(): array
    {
        return ['text' => 'ernestdefoe-callboard::emails.plain.expiring', 'html' => 'ernestdefoe-callboard::emails.html.expiring'];
    }

    public function getEmailSubject(TranslatorInterface $translator): string
    {
        return $translator->trans('ernestdefoe-callboard.email.expiring.subject', ['title' => $this->post->title]);
    }
}
