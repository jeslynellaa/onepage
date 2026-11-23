{{--
    A small, non-clickable copy of a button from the app, so help text can show readers
    exactly what to look for. Tones mirror the real controls (see components/document-actions).
--}}
@props(['tone' => 'neutral', 'icon' => null])

@php
    $style = match ($tone) {
        'primary' => 'rounded-xl bg-[#575df9] text-white',
        'danger' => 'rounded-xl bg-white text-red-600 border border-red-200',
        'save' => 'rounded-3xl bg-green-600 text-white',
        'blue' => 'rounded-3xl bg-blue-600 text-white',
        'amber' => 'rounded-lg bg-amber-600 text-white',
        default => 'rounded-xl bg-white text-gray-700 border border-gray-200',
    };
@endphp

<span class="inline-flex items-center gap-1.5 align-middle px-2.5 py-0.5 text-[13px] font-bold whitespace-nowrap {{ $style }}">
    @if ($icon)
        <i class="fa-solid {{ $icon }} text-[10px]" aria-hidden="true"></i>
    @endif
    {{ $slot }}
</span>
