{{-- One numbered step in a help article. --}}
@props(['number', 'title'])

<li class="flex gap-4">
    <span class="flex-none h-8 w-8 rounded-full bg-[#575df9] text-white text-sm font-bold flex items-center justify-center" aria-hidden="true">{{ $number }}</span>
    <div class="min-w-0 flex-1 pt-1">
        <h3 class="font-bold text-[#0B1020] text-[15px] leading-snug">{{ $title }}</h3>
        <div class="mt-1.5 text-sm leading-relaxed text-[#4A5268] space-y-2">
            {{ $slot }}
        </div>
    </div>
</li>
