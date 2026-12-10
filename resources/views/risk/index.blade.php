<x-layout>
    <style>
        .risk-level { padding: 3px 12px; border-radius: 9999px; font-weight: 700; font-size: 10px; text-transform: uppercase; }
        .risk-level-Low { background-color: rgba(80, 200, 120, 0.12); color: #2f8f52; }
        .risk-level-Medium { background-color: rgba(225, 193, 110, 0.2); color: #96731f; }
        .risk-level-High { background-color: rgba(220, 38, 38, 0.12); color: #b91c1c; }
        .risk-status { padding: 3px 12px; border-radius: 9999px; font-weight: 700; font-size: 10px; }
        .process-tab { padding: 8px 16px; border-radius: 10px 10px 0 0; font-weight: 700; font-size: 12px; white-space: nowrap; border: 1px solid transparent; border-bottom: none; }
        .process-tab.active { background: #fff; border-color: rgb(229 231 235); color: #575df9; }
        .process-tab:not(.active) { color: #6b7280; }
        .process-tab:not(.active):hover { color: #374151; background: rgba(255,255,255,0.5); }
    </style>

    <div class="mx-auto w-full px-5 py-3">
        <div class="flex justify-between items-center mb-6">
            <h3 class="text-sm font-bold text-gray-400 uppercase tracking-widest">Risk Register</h3>
            <div class="flex gap-2">
                <a href="{{ route('soar.index') }}" class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-600 px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-50 transition">
                    <i class="fa-solid fa-diagram-project text-[10px]"></i> SOAR Board
                </a>
                <a href="{{ route('risk.dashboard') }}" class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-600 px-4 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-50 transition">
                    <i class="fa-solid fa-gauge text-[10px]"></i> Dashboard
                </a>
                <a href="{{ route('risk.create') }}" class="inline-flex items-center gap-2 bg-[#575df9] text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-lg hover:bg-[#464bd4] hover:-translate-y-0.5 active:translate-y-0 transition-all duration-200">
                    <i class="fa-solid fa-plus text-[10px]"></i> Raise Risk / Opportunity
                </a>
            </div>
        </div>

        <!-- Filters -->
        <form method="GET" class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-4 mb-4 flex flex-wrap gap-3 items-end">
            <input type="hidden" name="section" value="{{ request('section') }}">
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Status</label>
                <select name="status" class="rounded-lg border-gray-200 text-sm p-2.5 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                    <option value="">All</option>
                    @foreach (['Open', 'Under Assessment', 'Under Treatment', 'For Verification', 'Closed'] as $status)
                        <option value="{{ $status }}" @selected(request('status') == $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Level</label>
                <select name="level" class="rounded-lg border-gray-200 text-sm p-2.5 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                    <option value="">All</option>
                    @foreach (['Low', 'Medium', 'High'] as $level)
                        <option value="{{ $level }}" @selected(request('level') == $level)>{{ $level }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">From</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-lg border-gray-200 text-sm p-2.5 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">To</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-lg border-gray-200 text-sm p-2.5 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
            </div>
            <button type="submit" class="bg-gray-800 text-white px-4 py-2.5 rounded-lg text-sm font-bold hover:bg-gray-700 transition">Filter</button>
            <a href="{{ route('risk.index', request()->has('section') ? ['section' => request('section')] : []) }}" class="text-sm font-bold text-gray-500 px-2">Reset</a>

            <div class="flex-1"></div>
            <a href="{{ route('risk.export.pdf', request()->query()) }}" class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-600 px-3 py-2.5 rounded-lg text-sm font-bold hover:bg-gray-50 transition">
                <i class="fa-solid fa-file-pdf text-[10px]"></i> PDF
            </a>
            <a href="{{ route('risk.export.csv', request()->query()) }}" class="inline-flex items-center gap-2 bg-white border border-gray-200 text-gray-600 px-3 py-2.5 rounded-lg text-sm font-bold hover:bg-gray-50 transition">
                <i class="fa-solid fa-file-csv text-[10px]"></i> CSV
            </a>
        </form>

        @php
            $otherParams = request()->except(['section', 'page']);
            $activeSection = request('section');
        @endphp

        <!-- Process tabs -->
        <div class="flex gap-1 px-2 overflow-x-auto">
            <a href="{{ route('risk.index', $otherParams) }}" class="process-tab {{ ! $activeSection ? 'active' : '' }}">
                All
            </a>
            @foreach ($sections as $section)
                <a href="{{ route('risk.index', array_merge($otherParams, ['section' => $section->id])) }}"
                   title="{{ $section->title }}"
                   class="process-tab {{ (string) $activeSection === (string) $section->id ? 'active' : '' }}">
                    {{ $section->description ?: $section->title }}
                </a>
            @endforeach
        </div>

        <!-- Table -->
        <div class="overflow-hidden bg-white rounded-3xl border border-gray-200/80 shadow-sm px-5">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-separate border-spacing-0">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest w-12">#</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest">Effect</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest">Causal Factor</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest">Context</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest text-center">I/R</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest text-center">Probability</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest text-center">Rating</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest text-center">Level</th>
                            <th class="px-4 py-5 border-b border-gray-100 font-bold text-gray-400 uppercase text-[10px] tracking-widest">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse ($risks as $risk)
                            @php $rows = $risk->assessmentDisplayRows(); $rowspan = max($rows->count(), 1); @endphp
                            @if ($rows->isEmpty())
                                <tr class="group hover:bg-slate-50/50 transition-colors">
                                    <td class="px-4 py-4 text-gray-400">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-4 max-w-xs">
                                        <a href="{{ route('risk.show', $risk) }}" class="font-semibold text-gray-800 hover:text-[#575df9]">{{ $risk->description }}</a>
                                        <div class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $risk->reference_no }}</div>
                                    </td>
                                    <td class="px-4 py-4 text-gray-600">{{ $risk->cause ?: '—' }}</td>
                                    <td class="px-4 py-4 text-gray-600">{{ $risk->context ?: '—' }}</td>
                                    <td class="px-4 py-4 text-center text-gray-400 italic text-xs" colspan="4">Not assessed</td>
                                    <td class="px-4 py-4 text-gray-600">{{ $risk->remarks ?: '—' }}</td>
                                </tr>
                            @else
                                @foreach ($rows as $assessment)
                                    <tr class="group hover:bg-slate-50/50 transition-colors">
                                        @if ($loop->first)
                                            <td class="px-4 py-4 text-gray-400 align-top" rowspan="{{ $rowspan }}">{{ $loop->parent->iteration }}</td>
                                            <td class="px-4 py-4 max-w-xs align-top" rowspan="{{ $rowspan }}">
                                                <a href="{{ route('risk.show', $risk) }}" class="font-semibold text-gray-800 hover:text-[#575df9]">{{ $risk->description }}</a>
                                                <div class="text-[10px] text-gray-400 font-mono mt-0.5">{{ $risk->reference_no }}</div>
                                            </td>
                                            <td class="px-4 py-4 text-gray-600 align-top" rowspan="{{ $rowspan }}">{{ $risk->cause ?: '—' }}</td>
                                            <td class="px-4 py-4 text-gray-600 align-top" rowspan="{{ $rowspan }}">{{ $risk->context ?: '—' }}</td>
                                        @endif
                                        <td class="px-4 py-4 text-center font-bold uppercase text-xs {{ $assessment->stage === 'inherent' ? 'text-amber-600' : 'text-emerald-600' }}">
                                            {{ $assessment->stage === 'inherent' ? 'I' : 'R' }}
                                        </td>
                                        <td class="px-4 py-4 text-center text-gray-700">{{ $assessment->likelihood }}</td>
                                        <td class="px-4 py-4 text-center font-bold text-gray-700">{{ $assessment->rating }}</td>
                                        <td class="px-4 py-4 text-center">
                                            <span class="risk-level risk-level-{{ $assessment->level }}">{{ $assessment->level }}</span>
                                        </td>
                                        @if ($loop->first)
                                            <td class="px-4 py-4 text-gray-600 align-top" rowspan="{{ $rowspan }}">{{ $risk->remarks ?: '—' }}</td>
                                        @endif
                                    </tr>
                                @endforeach
                            @endif
                        @empty
                            <tr>
                                <td colspan="9" class="text-center py-10 text-gray-400 italic font-medium">No risks or opportunities recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="py-4">
                {{ $risks->links() }}
            </div>
        </div>
    </div>
</x-layout>
