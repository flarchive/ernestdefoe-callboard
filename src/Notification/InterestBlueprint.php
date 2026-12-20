<?php

namespace ErnestDefoe\Callboard\Notification;

use ErnestDefoe\Callboard\Interest;
use Flarum\Database\AbstractModel;
use Flarum\Locale\TranslatorInterface;
use Flarum\Notification\AlertableInterface;
use Flarum\Notification\Blueprint\BlueprintInterface;
use Flarum\Notification\MailableInterface;
use Flarum\User\User;

/**
 * Someone is interested in your post: sent to the post's author, from the
 * member. The subject is the request (it has an API resource); the post's id,
 * slug and title ride in the data so the alert links without a query. The
 * member's note is never in the alert or the email: it is read on the post.
 */
class InterestBlueprint implements BlueprintInterface, AlertableInterface, MailableInterface
{
    public function __construct(public Interest $interest, public ?User $from)
    {
    }

    public function getFromUser(): ?User
    {
        return $this->from;
    }

    public function getSubject(): ?AbstractModel
    {
        return $this->interest;
    }

    public function getData(): mixed
    {
        $post = $this->interest->post;

        return ['post' => $post?->id, 'slug' => $post?->slug, 'title' => $post?->title, 'skill' => $this->interest->skill];
    }

    public static function getType(): string
    {
        return 'callboardInterest';
    }

    public static function getSubjectModel(): string
    {
        return Interest::class;
    }

    public function getEmailViews(): array
    {
        return ['text' => 'ernestdefoe-callboard::emails.plain.interest', 'html' => 'ernestdefoe-callboard::emails.html.interest'];
    }

    public function getEmailSubject(TranslatorInterface $translator): string
    {
        return $translator->trans('ernestdefoe-callboard.email.interest.subject', ['title' => $this->interest->post?->title]);
    }
}
