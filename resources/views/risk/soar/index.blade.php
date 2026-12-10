<x-layout>
    @php
        $quadrants = [
            'strength' => ['label' => 'Strengths', 'color' => 'bg-emerald-50 border-emerald-100 text-emerald-700'],
            'opportunity' => ['label' => 'Opportunities', 'color' => 'bg-blue-50 border-blue-100 text-blue-700'],
            'aspiration' => ['label' => 'Aspirations', 'color' => 'bg-amber-50 border-amber-100 text-amber-700'],
            'result' => ['label' => 'Results', 'color' => 'bg-purple-50 border-purple-100 text-purple-700'],
        ];
    @endphp

    <div class="mx-auto w-full max-w-6xl px-5 py-3">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-sm font-bold text-gray-400 uppercase tracking-widest">SOAR Board</h3>
            <a href="{{ route('risk.index') }}" class="text-sm font-bold text-[#575df9] hover:underline">Back to Register</a>
        </div>

        <details class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-5 mb-6">
            <summary class="cursor-pointer font-bold text-gray-800">+ Add SOAR Entry</summary>
            <form method="POST" action="{{ route('soar.store') }}" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Quadrant</label>
                    <select name="quadrant" required class="w-full rounded-lg border-gray-200 text-sm p-3">
                        @foreach ($quadrants as $key => $q)
                            <option value="{{ $key }}">{{ $q['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Period</label>
                    <input type="text" name="period" placeholder="e.g. 2026 Q3" class="w-full rounded-lg border-gray-200 text-sm p-3">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Title</label>
                    <input type="text" name="title" required class="w-full rounded-lg border-gray-200 text-sm p-3">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Description</label>
                    <textarea name="description" rows="2" class="w-full rounded-lg border-gray-200 text-sm p-3"></textarea>
                </div>
                <div class="md:col-span-2">
                    <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-emerald-700 transition">Add Entry</button>
                </div>
            </form>
        </details>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach ($quadrants as $key => $q)
                <div class="rounded-2xl border {{ $q['color'] }} p-5">
                    <h2 class="font-bold mb-3">{{ $q['label'] }}</h2>
                    @forelse ($entries[$key] ?? [] as $entry)
                        <div class="bg-white/70 rounded-xl p-3 mb-2">
                            <div class="flex justify-between items-start gap-2">
                                <div>
                                    <div class="font-bold text-gray-800 text-sm">{{ $entry->title }}</div>
                                    @if ($entry->period)
                                        <div class="text-[10px] text-gray-400 uppercase font-bold">{{ $entry->period }}</div>
                                    @endif
                                    @if ($entry->description)
                                        <p class="text-xs text-gray-600 mt-1">{{ $entry->description }}</p>
                                    @endif
                                    @if ($entry->risks->isNotEmpty())
                                        <div class="text-[10px] text-gray-500 mt-1">
                                            Linked: {{ $entry->risks->pluck('reference_no')->implode(', ') }}
                                        </div>
                                    @endif
                                </div>
                                <div class="flex flex-col gap-1 items-end">
                                    <form method="POST" action="{{ route('soar.generateRisk', $entry) }}">
                                        @csrf
                                        <button type="submit" class="text-[10px] font-bold text-[#575df9] hover:underline whitespace-nowrap">Generate Risk</button>
                                    </form>
                                    <form method="POST" action="{{ route('soar.destroy', $entry) }}" onsubmit="return confirm('Delete this SOAR entry? Linked risks will be detached, not deleted.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-[10px] font-bold text-red-500 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400 italic">No entries yet.</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </div>
</x-layout>
