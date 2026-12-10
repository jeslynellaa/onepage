<x-layout>
    @php
        $totalRisks = collect($countsByStatus)->sum();
        $maxTrend = max(1, collect($trend)->max('count'));
        $maxHeat = max(1, collect($heatMap)->flatten()->max());
        $levelColors = ['Low' => '#2f8f52', 'Medium' => '#96731f', 'High' => '#b91c1c'];
    @endphp

    <div class="mx-auto w-full max-w-6xl px-5 py-3">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-sm font-bold text-gray-400 uppercase tracking-widest">Risk Dashboard</h3>
            <a href="{{ route('risk.index') }}" class="text-sm font-bold text-[#575df9] hover:underline">Back to Register</a>
        </div>

        <!-- Summary tiles -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-4">
                <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">Total</div>
                <div class="text-2xl font-black text-gray-800 mt-1">{{ $totalRisks }}</div>
            </div>
            @foreach (['Low', 'Medium', 'High'] as $level)
                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-4">
                    <div class="text-[10px] font-bold text-gray-400 uppercase tracking-wide">{{ $level }}</div>
                    <div class="text-2xl font-black mt-1" style="color: {{ $levelColors[$level] }}">{{ $countsByLevel[$level] ?? 0 }}</div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-6">
            <!-- Heat map -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4">Risk Heat Map</h2>
                <div class="flex flex-col-reverse gap-1">
                    @for ($l = 1; $l <= 5; $l++)
                        <div class="grid grid-cols-3 gap-1">
                            @for ($c = 0; $c <= 2; $c++)
                                @php
                                    $count = $heatMap[$l - 1][$c] ?? 0;
                                    $opacity = $count > 0 ? 0.25 + (0.75 * $count / $maxHeat) : 0.06;
                                @endphp
                                <div class="h-14 rounded-lg flex items-center justify-center text-sm font-bold text-gray-700"
                                     style="background-color: rgba(87, 93, 249, {{ $opacity }})">
                                    {{ $count > 0 ? $count : '' }}
                                </div>
                            @endfor
                        </div>
                    @endfor
                </div>
                <p class="text-xs text-gray-400 mt-3">Rows = Probability (1–5, bottom to top), Columns = Consequence (Low/Moderate/High, left to right). Based on each risk's latest assessment.</p>
            </div>

            <!-- Trend -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4">Open Risks Over Time</h2>
                <svg viewBox="0 0 320 140" class="w-full h-40">
                    @php
                        $trendCount = count($trend);
                        $points = collect($trend)->values()->map(function ($point, $i) use ($maxTrend, $trendCount) {
                            $x = 20 + $i * (280 / max(1, $trendCount - 1));
                            $y = 120 - ($point['count'] / $maxTrend) * 100;
                            return "$x,$y";
                        })->implode(' ');
                    @endphp
                    <polyline fill="none" stroke="#575df9" stroke-width="2" points="{{ $points }}" />
                    @foreach ($trend as $i => $point)
                        @php $x = 20 + $i * (280 / max(1, count($trend) - 1)); $y = 120 - ($point['count'] / $maxTrend) * 100; @endphp
                        <circle cx="{{ $x }}" cy="{{ $y }}" r="3" fill="#575df9" />
                        <text x="{{ $x }}" y="135" font-size="8" text-anchor="middle" fill="#9ca3af">{{ $point['label'] }}</text>
                        <text x="{{ $x }}" y="{{ $y - 6 }}" font-size="8" text-anchor="middle" fill="#4b5563">{{ $point['count'] }}</text>
                    @endforeach
                </svg>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <!-- By process -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4">By Process</h2>
                @forelse ($countsByProcess as $name => $count)
                    <div class="flex justify-between text-sm py-1.5 border-b border-gray-50 last:border-0">
                        <span class="text-gray-600">{{ $name }}</span>
                        <span class="font-bold text-gray-800">{{ $count }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 italic">No data.</p>
                @endforelse
            </div>

            <!-- By status -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-4">By Status</h2>
                @forelse ($countsByStatus as $status => $count)
                    <div class="flex justify-between text-sm py-1.5 border-b border-gray-50 last:border-0">
                        <span class="text-gray-600">{{ $status }}</span>
                        <span class="font-bold text-gray-800">{{ $count }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 italic">No data.</p>
                @endforelse
            </div>

            <!-- Overdue / due soon -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-2">Overdue Actions ({{ $overdueTreatments->count() }})</h2>
                @forelse ($overdueTreatments->take(5) as $treatment)
                    <a href="{{ route('risk.show', $treatment->risk) }}" class="block text-sm py-1.5 border-b border-gray-50 last:border-0 text-red-600 hover:underline truncate">
                        {{ $treatment->risk->reference_no }} — {{ Str::limit($treatment->action, 40) }}
                    </a>
                @empty
                    <p class="text-sm text-gray-400 italic mb-3">None.</p>
                @endforelse

                <h2 class="font-bold text-gray-800 mb-2 mt-4">Due Soon ({{ $dueSoonTreatments->count() }})</h2>
                @forelse ($dueSoonTreatments->take(5) as $treatment)
                    <a href="{{ route('risk.show', $treatment->risk) }}" class="block text-sm py-1.5 border-b border-gray-50 last:border-0 text-amber-600 hover:underline truncate">
                        {{ $treatment->risk->reference_no }} — {{ Str::limit($treatment->action, 40) }}
                    </a>
                @empty
                    <p class="text-sm text-gray-400 italic">None.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>
