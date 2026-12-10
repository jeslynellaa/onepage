@php
    $likelihoodLabels = $matrix->likelihood_labels;
@endphp

<div id="target-rating-form" class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Target Probability</label>
        <select name="target_likelihood" class="target-likelihood w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            <option value="">— Not set —</option>
            @for ($l = 5; $l >= 1; $l--)
                <option value="{{ $l }}" @selected(($risk->target_likelihood ?? null) == $l)>{{ $l }} — {{ $likelihoodLabels[$l] ?? '' }}</option>
            @endfor
        </select>
    </div>
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Target Consequence</label>
        <select name="target_consequence" class="target-consequence w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            <option value="">— Not set —</option>
            <option value="1" @selected(($risk->target_consequence_rating ?? null) == 1)>Low (1)</option>
            <option value="3" @selected(($risk->target_consequence_rating ?? null) == 3)>Moderate (3)</option>
            <option value="5" @selected(($risk->target_consequence_rating ?? null) == 5)>High (5)</option>
        </select>
    </div>
    <div class="md:col-span-2 text-xs">
        <span class="font-bold text-gray-500 uppercase text-[10px]">Target Rating / Level: </span>
        <span class="target-rating-level font-bold">
            {{ isset($risk) && $risk->target_rating ? "{$risk->target_rating} ({$risk->target_level})" : '—' }}
        </span>
    </div>
</div>

<script>
    (function () {
        const container = document.getElementById('target-rating-form');
        if (!container || container.dataset.bound) return;
        container.dataset.bound = '1';

        const bandThresholds = @json($matrix->band_thresholds);
        const bandTextColors = { Low: '#2f8f52', Medium: '#96731f', High: '#b91c1c' };

        function levelFor(rating) {
            const sorted = [...bandThresholds].sort((a, b) => b.min - a.min);
            const band = sorted.find(b => rating >= b.min);
            return band ? band.level : null;
        }

        const likelihoodSelect = container.querySelector('.target-likelihood');
        const consequenceSelect = container.querySelector('.target-consequence');
        const levelEl = container.querySelector('.target-rating-level');

        function recompute() {
            const likelihood = parseInt(likelihoodSelect.value, 10);
            const consequence = parseInt(consequenceSelect.value, 10);

            if (!likelihood || !consequence) {
                levelEl.textContent = '—';
                levelEl.style.color = '';
                return;
            }

            const rating = likelihood * consequence;
            const level = levelFor(rating);
            levelEl.textContent = `${rating} (${level || 'n/a'})`;
            levelEl.style.color = bandTextColors[level] || '#374151';
        }

        likelihoodSelect.addEventListener('change', recompute);
        consequenceSelect.addEventListener('change', recompute);
    })();
</script>
