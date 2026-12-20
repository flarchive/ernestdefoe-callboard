<x-mail::plain.notification>
{!! $translator->trans('ernestdefoe-callboard.email.answered.body_'.$blueprint->interest->status, ['recipient_display_name' => $user->display_name, 'author' => $blueprint->from?->display_name ?? '', 'title' => $blueprint->interest->post?->title]) !!}

{!! $url->to('forum')->route('callboard.post', ['id' => $blueprint->interest->post_id.'-'.$blueprint->interest->post?->slug]) !!}
</x-mail::plain.notification>
