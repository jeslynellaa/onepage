{{-- A tip or warning box in a help article. --}}
@props(['tone' => 'info', 'title' => null])

@php
    [$box, $icon] = match ($tone) {
        'warning' => ['bg-amber-50 border-amber-200 text-amber-900', 'fa-triangle-exclamation'],
        'danger' => ['bg-red-50 border-red-200 text-red-800', 'fa-circle-exclamation'],
        default => ['bg-indigo-50/60 border-indigo-100 text-[#2E3270]', 'fa-lightbulb'],
    };
@endphp

<div class="rounded-2xl border px-4 py-3 text-sm leading-relaxed flex gap-3 {{ $box }}">
    <i class="fa-solid {{ $icon }} mt-1 flex-none" aria-hidden="true"></i>
    <div class="min-w-0 space-y-1">
        @if ($title)
            <p class="font-bold">{{ $title }}</p>
        @endif
        {{ $slot }}
    </div>
</div>
