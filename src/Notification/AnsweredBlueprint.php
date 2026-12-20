<?php

namespace ErnestDefoe\Callboard\Notification;

use ErnestDefoe\Callboard\Interest;
use Flarum\Database\AbstractModel;
use Flarum\Locale\TranslatorInterface;
use Flarum\Notification\AlertableInterface;
use Flarum\Notification\Blueprint\BlueprintInterface;
use Flarum\Notification\MailableInterface;
use Flarum\User\User;

/** The author answered your request (accepted or declined): sent to the member, from the author. */
class AnsweredBlueprint implements BlueprintInterface, AlertableInterface, MailableInterface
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

        return ['post' => $post?->id, 'slug' => $post?->slug, 'title' => $post?->title, 'status' => $this->interest->status];
    }

    public static function getType(): string
    {
        return 'callboardAnswered';
    }

    public static function getSubjectModel(): string
    {
        return Interest::class;
    }

    public function getEmailViews(): array
    {
        return ['text' => 'ernestdefoe-callboard::emails.plain.answered', 'html' => 'ernestdefoe-callboard::emails.html.answered'];
    }

    public function getEmailSubject(TranslatorInterface $translator): string
    {
        return $translator->trans("ernestdefoe-callboard.email.answered.subject_{$this->interest->status}", ['title' => $this->interest->post?->title]);
    }
}
