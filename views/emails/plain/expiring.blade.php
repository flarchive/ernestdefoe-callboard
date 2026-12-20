<x-mail::plain.notification>
{!! $translator->trans('ernestdefoe-callboard.email.expiring.body', ['recipient_display_name' => $user->display_name, 'title' => $blueprint->post->title, 'date' => $blueprint->post->expires_at?->toFormattedDateString()]) !!}

{!! $url->to('forum')->route('callboard.post', ['id' => $blueprint->post->id.'-'.$blueprint->post->slug]) !!}
</x-mail::plain.notification>
