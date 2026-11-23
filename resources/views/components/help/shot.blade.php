{{-- A screenshot in a help article. Images live in public/images/help/. --}}
@props(['src', 'alt', 'caption' => null])

<figure class="mt-3">
    <img src="{{ asset('images/help/'.$src) }}" alt="{{ $alt }}" loading="lazy"
        class="block w-full max-w-full h-auto rounded-xl border border-gray-200 shadow-sm">
    @if ($caption)
        <figcaption class="mt-1.5 text-xs text-gray-500">{{ $caption }}</figcaption>
    @endif
</figure>
