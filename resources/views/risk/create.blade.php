<x-layout>
    <div class="mx-auto w-full max-w-4xl px-5 py-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-gray-400 mb-1">
            <a href="{{ route('risk.index') }}" class="hover:underline">Risk Register</a> / Raise Risk or Opportunity
        </p>
        <h1 class="text-2xl font-bold text-gray-900 mb-6">Raise a Risk / Opportunity</h1>

        <form method="POST" action="{{ route('risk.store') }}" id="risk-form">
            @csrf

            @if ($fromSoar)
                <input type="hidden" name="soar_entry_id" value="{{ $fromSoar->id }}">
                <div class="bg-indigo-50 border border-indigo-100 text-indigo-800 text-sm rounded-2xl px-4 py-3 mb-4">
                    Generated from SOAR entry: <strong>{{ $fromSoar->title }}</strong>
                </div>
            @endif

            <!-- Section 1: Core details (F-BPL-004's Effect / Causal Factor / Context) -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden mb-5">
                <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-4 border-b border-gray-100 flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-600">1</span>
                    <h2 class="font-bold text-gray-800">Core Details</h2>
                </div>
                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Type</label>
                        <select name="type" required class="w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                            <option value="risk">Risk (Threat)</option>
                            <option value="opportunity">Opportunity</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Process / Area</label>
                        <select name="section_id" class="w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                            <option value="">— Select —</option>
                            @foreach ($sections as $section)
                                <option value="{{ $section->id }}">{{ $section->title }}</option>
                            @endforeach
                        </select>
                        <p class="text-xs text-gray-400 mt-1">The process's owner will own this risk — there's no separate owner to assign.</p>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Effect (the risk or opportunity itself)</label>
                        <textarea name="description" rows="2" required class="w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">{{ $fromSoar ? $fromSoar->description : '' }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Causal Factor</label>
                        <textarea name="cause" rows="2" class="w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Context</label>
                        <textarea name="context" rows="2" placeholder="e.g. who/what is affected, when it applies" class="w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Remarks</label>
                        <input type="text" name="remarks" placeholder="e.g. new risk" class="w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10">
                    </div>
                </div>
            </div>

            <!-- Section 2: Inherent assessment (optional at creation) -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden mb-5">
                <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-4 border-b border-gray-100 flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-600">2</span>
                    <h2 class="font-bold text-gray-800">Inherent Assessment</h2>
                    <span class="normal-case text-xs font-semibold bg-gray-200/80 text-gray-600 px-2 py-0.5 rounded-full">Optional</span>
                </div>
                <div class="p-6">
                    @include('risk.partials.assessment-form', ['matrix' => $matrix, 'stage' => 'inherent'])
                    <div class="mt-4">
                        <label class="block text-xs font-bold uppercase text-gray-500 tracking-wide mb-1.5">Assessment Remarks</label>
                        <textarea name="assessment_remarks" rows="2" class="w-full rounded-lg border-gray-200 text-sm p-3 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10"></textarea>
                    </div>
                </div>
            </div>

            <!-- Section 3: Target rating (optional goal) -->
            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden mb-5">
                <div class="bg-gradient-to-r from-gray-50 to-white px-6 py-4 border-b border-gray-100 flex items-center gap-2">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-blue-50 text-xs font-bold text-blue-600">3</span>
                    <h2 class="font-bold text-gray-800">Target Rating</h2>
                    <span class="normal-case text-xs font-semibold bg-gray-200/80 text-gray-600 px-2 py-0.5 rounded-full">Optional</span>
                </div>
                <div class="p-6">
                    @include('risk.partials.target-rating-form', ['matrix' => $matrix])
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('risk.index') }}" class="bg-white border border-gray-200 text-gray-600 px-5 py-2.5 rounded-xl text-sm font-bold hover:bg-gray-50 transition">Cancel</a>
                <button type="submit" class="bg-emerald-600 text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow hover:bg-emerald-700 transition">Save Risk</button>
            </div>
        </form>
    </div>
</x-layout>
