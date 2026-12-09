@props(['route'])

{{-- Export button for a document list page: the master list grouped by process, as PDF or CSV. --}}
<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative inline-block text-left">
    <button type="button" @click="open = !open" :aria-expanded="open" aria-haspopup="true"
        class="inline-flex items-center gap-2 bg-white text-gray-700 border border-gray-200 px-5 py-2.5 rounded-xl text-sm font-bold shadow-sm hover:border-[#575df9] hover:text-[#575df9] transition-all duration-200">
        <i class="fa-solid fa-file-export text-[11px]"></i>
        <span>Export List</span>
        <i class="fa-solid fa-chevron-down text-[9px]"></i>
    </button>

    <div x-show="open" x-cloak x-transition.origin.top.right
        class="absolute right-0 z-30 mt-2 w-60 rounded-xl border border-gray-100 bg-white shadow-lg py-1">
        <p class="px-4 pt-2 pb-1 text-[10px] font-bold uppercase tracking-widest text-gray-400">Grouped by process</p>
        <a href="{{ route($route, ['format' => 'pdf']) }}" target="_blank" rel="noopener" @click="open = false"
            class="flex items-center gap-3 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#575df9]">
            <i class="fa-solid fa-file-pdf w-4 text-red-500"></i> PDF
        </a>
        <a href="{{ route($route, ['format' => 'csv']) }}" @click="open = false"
            class="flex items-center gap-3 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 hover:text-[#575df9]">
            <i class="fa-solid fa-file-csv w-4 text-green-600"></i> Excel (CSV)
        </a>
    </div>
</div>
