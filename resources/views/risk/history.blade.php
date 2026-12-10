<x-layout>
    <style>
        .risk-level { padding: 3px 12px; border-radius: 9999px; font-weight: 700; font-size: 10px; text-transform: uppercase; }
        .risk-level-Low { background-color: rgba(80, 200, 120, 0.12); color: #2f8f52; }
        .risk-level-Medium { background-color: rgba(225, 193, 110, 0.2); color: #96731f; }
        .risk-level-High { background-color: rgba(220, 38, 38, 0.12); color: #b91c1c; }
    </style>

    <div class="mx-auto w-full max-w-3xl px-5 py-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">
            <a href="{{ route('risk.index') }}" class="hover:underline">Risk Register</a> /
            <a href="{{ route('risk.show', $risk) }}" class="hover:underline">{{ $risk->reference_no }}</a> / History
        </p>
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Re-assessment History — {{ $risk->reference_no }}</h1>

        <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6">
            @forelse ($risk->assessments as $assessment)
                <div class="flex items-start gap-4 py-4 border-b border-gray-50 last:border-0">
                    <span class="risk-level risk-level-{{ $assessment->level }} mt-1">{{ $assessment->level }}</span>
                    <div class="text-sm flex-1">
                        <div class="font-bold text-gray-800 capitalize">{{ $assessment->stage }} assessment — Rating {{ $assessment->rating }}</div>
                        <div class="text-gray-500 text-xs mt-0.5">
                            Probability {{ $assessment->likelihood }} × Consequence {{ $assessment->consequence_rating }}
                            · Assessed by {{ $assessment->assessedBy->first_name ?? 'Unknown' }} {{ $assessment->assessedBy->last_name ?? '' }}
                            on {{ $assessment->assessed_at->format('M d, Y H:i') }}
                        </div>
                        <div class="text-gray-400 text-xs mt-0.5">
                            @foreach ($assessment->consequenceRatings() as $key => $value)
                                @continue(is_null($value))
                                {{ \App\Services\RiskScoringService::CONSEQUENCE_CATEGORIES[$key] }}: {{ $value }}@if(!$loop->last), @endif
                            @endforeach
                        </div>
                        @if ($assessment->remarks)
                            <div class="text-gray-600 mt-1">{{ $assessment->remarks }}</div>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 italic">No assessments recorded yet.</p>
            @endforelse
        </div>
    </div>
</x-layout>
