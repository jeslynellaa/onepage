@php
    $likelihoodLabels = $matrix->likelihood_labels;
    $stageValue = $stage ?? 'inherent';
    $formId = $formId ?? 'assessment-'.$stageValue;
    $consequenceCategories = \App\Services\RiskScoringService::CONSEQUENCE_CATEGORIES;
    $existingRatings = $existingRatings ?? [];
    $selectedLikelihood = $selectedLikelihood ?? null;
@endphp

<div id="{{ $formId }}" class="assessment-form">
    <input type="hidden" name="stage" value="{{ $stageValue }}">

    <div class="mb-4">
        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Probability</label>
        <select name="likelihood" class="assessment-likelihood w-full max-w-xs rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            <option value="">— Select —</option>
            @for ($l = 5; $l >= 1; $l--)
                <option value="{{ $l }}" @selected($selectedLikelihood == $l)>{{ $l }} — {{ $likelihoodLabels[$l] ?? '' }}</option>
            @endfor
        </select>
    </div>

    <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Consequence (rate each applicable category)</label>
    <div class="overflow-x-auto">
        <table class="w-full text-xs border-separate border-spacing-0 mb-3">
            <thead>
                <tr class="text-gray-400 uppercase text-[10px] tracking-widest">
                    <th class="text-left px-2 py-1">Category</th>
                    <th class="px-2 py-1">NE</th>
                    <th class="px-2 py-1">Low (1)</th>
                    <th class="px-2 py-1">Moderate (3)</th>
                    <th class="px-2 py-1">High (5)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($consequenceCategories as $key => $label)
                    <tr class="border-t border-gray-100">
                        <td class="px-2 py-2 font-semibold text-gray-700">{{ $label }}</td>
                        @foreach (['' => 'NE', '1' => 'Low (1)', '3' => 'Moderate (3)', '5' => 'High (5)'] as $value => $optionLabel)
                            <td class="px-2 py-2 text-center">
                                <input type="radio"
                                    class="assessment-consequence-input"
                                    name="consequence_ratings[{{ $key }}]"
                                    value="{{ $value }}"
                                    data-category="{{ $key }}"
                                    @checked((string) ($existingRatings[$key] ?? '') === (string) $value)
                                    {{ $value === '' && ! isset($existingRatings[$key]) ? 'checked' : '' }}>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex gap-6 text-xs">
        <div><span class="font-bold text-gray-500 uppercase text-[10px]">Consequence Rating: </span><span class="assessment-consequence-rating text-gray-700">—</span></div>
        <div><span class="font-bold text-gray-500 uppercase text-[10px]">Overall Rating / Level: </span><span class="assessment-level font-bold">—</span></div>
    </div>
</div>

<script>
    (function () {
        const container = document.getElementById('{{ $formId }}');
        if (!container || container.dataset.bound) return;
        container.dataset.bound = '1';

        const bandThresholds = @json($matrix->band_thresholds);
        const bandTextColors = { Low: '#2f8f52', Medium: '#96731f', High: '#b91c1c' };

        function levelFor(rating) {
            const sorted = [...bandThresholds].sort((a, b) => b.min - a.min);
            const band = sorted.find(b => rating >= b.min);
            return band ? band.level : null;
        }

        const likelihoodSelect = container.querySelector('.assessment-likelihood');
        const consequenceRatingEl = container.querySelector('.assessment-consequence-rating');
        const levelEl = container.querySelector('.assessment-level');

        function recompute() {
            const likelihood = parseInt(likelihoodSelect.value, 10);
            const selected = Array.from(container.querySelectorAll('.assessment-consequence-input:checked'))
                .map(input => parseInt(input.value, 10))
                .filter(value => !isNaN(value));

            const consequenceRating = selected.length ? Math.max(...selected) : 0;
            consequenceRatingEl.textContent = consequenceRating || '—';

            if (!likelihood || !consequenceRating) {
                levelEl.textContent = '—';
                levelEl.style.color = '';
                return;
            }

            const rating = likelihood * consequenceRating;
            const level = levelFor(rating);
            levelEl.textContent = `${rating} (${level || 'n/a'})`;
            levelEl.style.color = bandTextColors[level] || '#374151';
        }

        likelihoodSelect.addEventListener('change', recompute);
        container.querySelectorAll('.assessment-consequence-input').forEach(input => input.addEventListener('change', recompute));
        recompute();
    })();
</script>
