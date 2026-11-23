<x-layout>
    <div class="mx-auto w-full max-w-6xl px-5 pt-3 pb-10">
        <h1 class="font-semibold text-gray-800">Help</h1>
        <p class="mt-1 text-sm text-[#5B6478]">Step-by-step guides for the things you do most in OnePage.</p>

        @foreach ($categories as $category => $articles)
            <section class="mt-8">
                <h2 class="mb-4 text-sm font-bold text-gray-400 uppercase tracking-widest">{{ $category }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                    @foreach ($articles as $slug => $article)
                        <a href="{{ route('help.show', $slug) }}"
                            class="group flex gap-4 bg-white rounded-2xl border border-gray-100 p-5 shadow-sm hover:border-[#575df9]/30 hover:shadow-lg transition-all duration-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#575df9]/40">
                            <span class="flex-none h-11 w-11 bg-indigo-50 text-[#575df9] rounded-xl flex items-center justify-center group-hover:bg-[#575df9] group-hover:text-white transition-all">
                                <i class="fa-solid {{ $article['icon'] }}" aria-hidden="true"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="block text-[15px] font-bold text-gray-800 leading-snug group-hover:text-[#575df9] transition-colors">{{ $article['title'] }}</span>
                                <span class="mt-1 block text-sm text-[#5B6478] leading-relaxed">{{ $article['summary'] }}</span>
                            </span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-layout>
