<x-layout>
    <div class="mx-auto w-full max-w-2xl px-5 py-3">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-sm font-bold text-gray-400 uppercase tracking-widest">Risk Matrix Settings</h3>
            <a href="{{ route('risk.index') }}" class="text-sm font-bold text-[#575df9] hover:underline">Back to Register</a>
        </div>

        <form method="POST" action="{{ route('risk.matrix-settings.update') }}" class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
            @csrf @method('PUT')

            <h2 class="font-bold text-gray-800 mb-3">Likelihood Labels</h2>
            <div class="grid grid-cols-5 gap-2 mb-6">
                @for ($i = 1; $i <= 5; $i++)
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">{{ $i }}</label>
                        <input type="text" name="likelihood_labels[{{ $i }}]" value="{{ $matrix->likelihood_labels[$i] ?? '' }}" class="w-full rounded-lg border-gray-200 text-xs p-2">
                    </div>
                @endfor
            </div>

            <h2 class="font-bold text-gray-800 mb-3">Consequence Labels</h2>
            <p class="text-xs text-gray-400 mb-3">Per SD-BPL-01, consequence is only ever rated Low (1), Moderate (3), or High (5) — never a continuous scale.</p>
            <div class="grid grid-cols-3 gap-2 mb-6">
                @foreach ([1, 3, 5] as $i)
                    <div>
                        <label class="block text-[10px] font-bold text-gray-400 uppercase mb-1">{{ $i }}</label>
                        <input type="text" name="severity_labels[{{ $i }}]" value="{{ $matrix->severity_labels[$i] ?? '' }}" class="w-full rounded-lg border-gray-200 text-xs p-2">
                    </div>
                @endforeach
            </div>

            <h2 class="font-bold text-gray-800 mb-3">Band Thresholds</h2>
            <p class="text-xs text-gray-400 mb-3">The level applied to a risk is the highest band whose minimum rating the risk's score meets or exceeds.</p>
            <div class="space-y-2 mb-6">
                @foreach ($matrix->band_thresholds as $i => $band)
                    <div class="flex gap-3 items-center">
                        <input type="text" name="band_thresholds[{{ $i }}][level]" value="{{ $band['level'] }}" class="rounded-lg border-gray-200 text-sm p-2 w-40">
                        <span class="text-xs text-gray-400">min rating ≥</span>
                        <input type="number" name="band_thresholds[{{ $i }}][min]" value="{{ $band['min'] }}" min="1" max="25" class="rounded-lg border-gray-200 text-sm p-2 w-20">
                    </div>
                @endforeach
            </div>

            <button type="submit" class="bg-emerald-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold hover:bg-emerald-700 transition">Save Settings</button>
        </form>
    </div>
</x-layout>
