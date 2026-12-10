<x-layout>
    <style>
        .risk-level { padding: 3px 12px; border-radius: 9999px; font-weight: 700; font-size: 10px; text-transform: uppercase; }
        .risk-level-Low { background-color: rgba(80, 200, 120, 0.12); color: #2f8f52; }
        .risk-level-Medium { background-color: rgba(225, 193, 110, 0.2); color: #96731f; }
        .risk-level-High { background-color: rgba(220, 38, 38, 0.12); color: #b91c1c; }
    </style>

    @php
        $latestInherent = $risk->inherentAssessment();
        $latestResidual = $risk->residualAssessment();
    @endphp

    <div class="mx-auto w-full max-w-5xl px-5 py-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">
            <a href="{{ route('risk.index') }}" class="hover:underline">Risk Register</a> / {{ $risk->reference_no }}
        </p>

        <div class="flex justify-between items-start mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">{{ $risk->reference_no }}</h1>
                <div class="flex items-center gap-2 mt-2">
                    <span class="risk-status text-[10px] font-bold uppercase px-3 py-1 rounded-full bg-gray-100 text-gray-600">{{ $risk->status }}</span>
                    @if ($latestResidual ?? $latestInherent)
                        @php $shown = $latestResidual ?: $latestInherent; @endphp
                        <span class="risk-level risk-level-{{ $shown->level }}">{{ $shown->level }} ({{ $shown->rating }})</span>
                    @endif
                </div>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('risk.export.pdf.single', $risk) }}" class="bg-white border border-gray-200 text-gray-600 px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-50 transition">
                    <i class="fa-solid fa-file-pdf text-[10px]"></i> PDF
                </a>
                @can('update', $risk)
                    <a href="{{ route('risk.edit', $risk) }}" class="bg-white border border-gray-200 text-gray-600 px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-50 transition">Edit</a>
                @endcan
                @can('close', $risk)
                    @if ($risk->status !== 'Closed')
                        <form method="POST" action="{{ route('risk.close', $risk) }}" onsubmit="return confirm('Close this risk? All treatments must already be verified.');">
                            @csrf @method('PUT')
                            <button type="submit" class="bg-gray-800 text-white px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-700 transition">Close Risk</button>
                        </form>
                    @endif
                @endcan
            </div>
        </div>

        <!-- Details -->
        <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6 mb-5 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div><span class="font-bold text-gray-400 uppercase text-[10px] block">Type</span> <span class="capitalize">{{ $risk->type }}</span></div>
            <div><span class="font-bold text-gray-400 uppercase text-[10px] block">Process</span> {{ $risk->section->title ?? '—' }}</div>
            <div><span class="font-bold text-gray-400 uppercase text-[10px] block">Process Owner</span> {{ $risk->section?->processOwner ? $risk->section->processOwner->last_name.', '.$risk->section->processOwner->first_name : 'Unassigned' }}</div>
            <div><span class="font-bold text-gray-400 uppercase text-[10px] block">Raised At</span> {{ optional($risk->raised_at)->format('M d, Y') }}</div>
            <div class="md:col-span-2"><span class="font-bold text-gray-400 uppercase text-[10px] block">Effect</span> {{ $risk->description }}</div>
            @if ($risk->cause)
                <div><span class="font-bold text-gray-400 uppercase text-[10px] block">Causal Factor</span> {{ $risk->cause }}</div>
            @endif
            @if ($risk->context)
                <div><span class="font-bold text-gray-400 uppercase text-[10px] block">Context</span> {{ $risk->context }}</div>
            @endif
            @if ($risk->remarks)
                <div class="md:col-span-2"><span class="font-bold text-gray-400 uppercase text-[10px] block">Remarks</span> {{ $risk->remarks }}</div>
            @endif
        </div>

        <!-- Assessment history -->
        <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden mb-5">
            <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                <h2 class="font-bold text-gray-800">Assessment History</h2>
                <a href="{{ route('risk.history', $risk) }}" class="text-xs font-bold text-gray-500 hover:underline">Full history</a>
            </div>
            <div class="p-6">
                @can('assess', $risk)
                    <details class="mb-5">
                        <summary class="cursor-pointer text-sm font-bold text-[#575df9]">+ Record an assessment</summary>
                        <form method="POST" action="{{ route('risk.assessments.store', $risk) }}" class="mt-4">
                            @csrf
                            <div class="mb-3">
                                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Stage</label>
                                <select id="assessment-stage-select" class="rounded-lg border-gray-200 text-sm p-2.5">
                                    <option value="inherent">Inherent</option>
                                    <option value="residual">Residual</option>
                                </select>
                            </div>
                            @include('risk.partials.assessment-form', ['matrix' => $matrix, 'stage' => 'inherent', 'formId' => 'assessment-form-record'])
                            <div class="mt-3">
                                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Remarks</label>
                                <textarea name="remarks" rows="2" class="w-full rounded-lg border-gray-200 text-sm p-3"></textarea>
                            </div>
                            <button type="submit" class="mt-3 bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-emerald-700 transition">Save Assessment</button>
                        </form>
                        <script>
                            document.getElementById('assessment-stage-select').addEventListener('change', function () {
                                document.querySelector('#assessment-form-record input[name="stage"]').value = this.value;
                            });
                        </script>
                    </details>
                @endcan

                @forelse ($risk->assessments as $assessment)
                    <div class="flex items-start gap-3 py-3 border-b border-gray-50 last:border-0">
                        <span class="risk-level risk-level-{{ $assessment->level }} mt-0.5">{{ $assessment->level }}</span>
                        <div class="text-sm">
                            <div class="font-bold text-gray-800 capitalize">{{ $assessment->stage }} — Rating {{ $assessment->rating }}</div>
                            <div class="text-gray-500 text-xs">
                                Probability {{ $assessment->likelihood }} × Consequence {{ $assessment->consequence_rating }}
                                · {{ $assessment->assessed_at->format('M d, Y H:i') }}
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

        <!-- Treatments -->
        <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden mb-5">
            <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-800">Treatment / Action Plan</h2>
            </div>
            <div class="p-6">
                @can('treat', $risk)
                    <details class="mb-5">
                        <summary class="cursor-pointer text-sm font-bold text-[#575df9]">+ Add treatment action</summary>
                        <form method="POST" action="{{ route('risk.treatments.store', $risk) }}" class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Option</label>
                                <select name="option" required class="w-full rounded-lg border-gray-200 text-sm p-3">
                                    <option value="avoid">Avoid</option>
                                    <option value="reduce">Reduce</option>
                                    <option value="transfer">Transfer</option>
                                    <option value="accept">Accept</option>
                                    <option value="pursue">Pursue (opportunity)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Responsible</label>
                                <select name="responsible_id" class="w-full rounded-lg border-gray-200 text-sm p-3">
                                    <option value="">— Select —</option>
                                    @foreach ($users as $user)
                                        <option value="{{ $user->id }}">{{ $user->last_name }}, {{ $user->first_name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Target Date</label>
                                <input type="date" name="target_date" class="w-full rounded-lg border-gray-200 text-sm p-3">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Action Description</label>
                                <textarea name="action" rows="2" required class="w-full rounded-lg border-gray-200 text-sm p-3"></textarea>
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg text-sm font-bold hover:bg-emerald-700 transition">Add Treatment</button>
                            </div>
                        </form>
                    </details>
                @endcan

                @forelse ($risk->treatments as $treatment)
                    <div class="border border-gray-100 rounded-xl p-4 mb-3">
                        <div class="flex justify-between items-start">
                            <div>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">{{ $treatment->status }}</span>
                                <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-600 ml-1 capitalize">{{ $treatment->option }}</span>
                                @if ($treatment->isOverdue())
                                    <span class="text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-red-50 text-red-600 ml-1">Overdue</span>
                                @endif
                                <p class="text-sm text-gray-700 mt-2">{{ $treatment->action }}</p>
                                <p class="text-xs text-gray-500 mt-1">
                                    Responsible: {{ $treatment->responsible ? $treatment->responsible->last_name.', '.$treatment->responsible->first_name : 'Unassigned' }}
                                    @if ($treatment->target_date) · Target: {{ $treatment->target_date->format('M d, Y') }} @endif
                                </p>
                                @if ($treatment->effectiveness)
                                    <p class="text-xs text-gray-600 mt-1 font-semibold">Verified: {{ $treatment->effectiveness }}@if($treatment->verification_remarks) — {{ $treatment->verification_remarks }}@endif</p>
                                @endif
                            </div>

                            @can('treat', $risk)
                                @if ($treatment->status !== 'Closed')
                                    <form method="POST" action="{{ route('risk.treatments.status', [$risk, $treatment]) }}" class="flex items-center gap-2">
                                        @csrf @method('PUT')
                                        <select name="status" class="rounded-lg border-gray-200 text-xs p-2" onchange="this.form.submit()">
                                            @foreach (['Open', 'In Progress', 'For Verification'] as $status)
                                                <option value="{{ $status }}" @selected($treatment->status === $status)>{{ $status }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                @endif
                            @endcan
                        </div>

                        @can('verify', $risk)
                            @if ($treatment->status === 'For Verification')
                                <details class="mt-3">
                                    <summary class="cursor-pointer text-xs font-bold text-[#575df9]">Verify effectiveness</summary>
                                    <form method="POST" action="{{ route('risk.treatments.verify', [$risk, $treatment]) }}" class="mt-2 flex flex-col gap-2">
                                        @csrf @method('PUT')
                                        <select name="effectiveness" required class="rounded-lg border-gray-200 text-xs p-2">
                                            <option value="Effective">Effective</option>
                                            <option value="Partially Effective">Partially Effective</option>
                                            <option value="Not Effective">Not Effective</option>
                                        </select>
                                        <textarea name="verification_remarks" rows="2" placeholder="Remarks" class="rounded-lg border-gray-200 text-xs p-2"></textarea>
                                        <button type="submit" class="self-start bg-gray-800 text-white px-3 py-1.5 rounded-lg text-xs font-bold hover:bg-gray-700 transition">Confirm Verification</button>
                                    </form>
                                </details>
                            @endif
                        @endcan
                    </div>
                @empty
                    <p class="text-sm text-gray-400 italic">No treatment actions yet.</p>
                @endforelse
            </div>
        </div>

        <!-- SOAR linkage -->
        @if ($risk->soarEntries->isNotEmpty())
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden mb-5">
                <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-4 border-b border-gray-100">
                    <h2 class="font-bold text-gray-800">Linked SOAR Entries</h2>
                </div>
                <div class="p-6 flex flex-wrap gap-2">
                    @foreach ($risk->soarEntries as $entry)
                        <span class="text-xs font-semibold bg-indigo-50 text-indigo-700 px-3 py-1.5 rounded-full capitalize">{{ $entry->quadrant }}: {{ $entry->title }}</span>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Activity log -->
        <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden mb-10">
            <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-4 border-b border-gray-100">
                <h2 class="font-bold text-gray-800">Activity Log</h2>
            </div>
            <div class="p-6">
                @forelse ($risk->logs as $log)
                    <div class="flex justify-between text-sm py-2 border-b border-gray-50 last:border-0">
                        <span class="text-gray-700">{{ $log->description }}</span>
                        <span class="text-gray-400 text-xs">{{ $log->user->first_name ?? '' }} · {{ $log->performed_at->format('M d, Y H:i') }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 italic">No activity yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layout>
