<x-layout>
    <div class="mx-auto w-full max-w-6xl px-5 pt-1 pb-10">
        <h1 class="font-semibold text-gray-800">
            <a href="{{ route('help.index') }}">Help</a> > {{ $article['title'] }}
        </h1>

        <div class="mt-3 flex flex-col lg:flex-row gap-5 items-start">
            <article class="w-full lg:w-2/3 min-w-0 bg-white rounded-2xl shadow-md p-6 md:p-8">
                <p class="text-xs font-bold text-[#575df9] uppercase tracking-widest">{{ $article['category'] }}</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-[-0.02em] text-[#0B1020] leading-tight [text-wrap:balance]">{{ $article['title'] }}</h2>

                <div class="help-article mt-5 space-y-6 text-sm leading-relaxed text-[#4A5268] max-w-[68ch]">
                    @include('help.articles.'.$article['slug'])
                </div>
            </article>

            <nav class="w-full lg:w-1/3 lg:sticky lg:top-20 bg-white rounded-2xl border border-gray-100 shadow-sm p-5" aria-label="Help articles">
                @foreach ($categories as $category => $articles)
                    <p class="text-xs font-bold text-gray-400 uppercase tracking-widest {{ $loop->first ? '' : 'mt-5' }}">{{ $category }}</p>
                    <ul class="mt-2 space-y-1">
                        @foreach ($articles as $slug => $item)
                            @php($current = $slug === $article['slug'])
                            <li>
                                <a href="{{ route('help.show', $slug) }}" @if ($current) aria-current="page" @endif
                                    class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors {{ $current ? 'bg-indigo-50 text-[#575df9] font-bold' : 'text-gray-700 hover:bg-gray-50 hover:text-[#575df9]' }}">
                                    <i class="fa-solid {{ $item['icon'] }} w-4 text-center text-xs opacity-80" aria-hidden="true"></i>
                                    <span class="min-w-0">{{ $item['title'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </nav>
        </div>
    </div>
</x-layout>
