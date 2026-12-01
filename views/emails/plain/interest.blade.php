<x-mail::plain.notification>
{!! $translator->trans('ernestdefoe-callboard.email.interest.body', ['recipient_display_name' => $user->display_name, 'member' => $blueprint->from?->display_name ?? '', 'title' => $blueprint->interest->post?->title]) !!}

{!! $url->to('forum')->route('callboard.post', ['id' => $blueprint->interest->post_id.'-'.$blueprint->interest->post?->slug]) !!}
</x-mail::plain.notification>
