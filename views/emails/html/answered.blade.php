<x-mail::html.notification>
    <x-slot:body>
        <p>{{ $translator->trans('ernestdefoe-callboard.email.answered.body_'.$blueprint->interest->status, ['recipient_display_name' => $user->display_name, 'author' => $blueprint->from?->display_name ?? '', 'title' => $blueprint->interest->post?->title]) }}</p>
        <p><a href="{{ $url->to('forum')->route('callboard.post', ['id' => $blueprint->interest->post_id.'-'.$blueprint->interest->post?->slug]) }}">{{ $translator->trans('ernestdefoe-callboard.email.answered.link') }}</a></p>
    </x-slot:body>
</x-mail::html.notification>
