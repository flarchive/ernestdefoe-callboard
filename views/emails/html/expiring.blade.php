<x-mail::html.notification>
    <x-slot:body>
        <p>{{ $translator->trans('ernestdefoe-callboard.email.expiring.body', ['recipient_display_name' => $user->display_name, 'title' => $blueprint->post->title, 'date' => $blueprint->post->expires_at?->toFormattedDateString()]) }}</p>
        <p><a href="{{ $url->to('forum')->route('callboard.post', ['id' => $blueprint->post->id.'-'.$blueprint->post->slug]) }}">{{ $translator->trans('ernestdefoe-callboard.email.expiring.link') }}</a></p>
    </x-slot:body>
</x-mail::html.notification>
