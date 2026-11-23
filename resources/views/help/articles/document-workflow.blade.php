@php
    $stages = [
        ['status' => 'Draft', 'who' => 'Process owner', 'text' => 'The document is being written. The process owner (or a Document Controller) can edit it. When it\'s ready, the process owner clicks Send for Review.'],
        ['status' => 'For Review', 'who' => 'Reviewer', 'text' => 'The reviewer checks it. Nobody can edit it at this stage. The reviewer passes it, sends it back with comments, or fails it.'],
        ['status' => 'For Revision', 'who' => 'Process owner', 'text' => 'The reviewer or approver sent it back with comments. The process owner makes the changes and sends it for review again. It always goes back to the reviewer first.'],
        ['status' => 'For Approval', 'who' => 'Approver', 'text' => 'It passed review. The approver approves it, sends it back with comments, or doesn\'t approve it. Nobody can edit it at this stage.'],
        ['status' => 'Pending Code', 'who' => 'Document Controller', 'text' => 'It\'s approved. A Document Controller assigns its final code and revision number. Until then, the previous revision stays in force.'],
        ['status' => 'Active', 'who' => 'Everyone', 'text' => 'This is the revision in force, and everyone in the company can open it. The revision it replaces becomes Superseded.'],
    ];
@endphp

<p>Every System Procedure goes through the same steps before it becomes the official version. The status pill at the top of a document's page tells you where it is.</p>

<p>Each section has three people assigned to it: a <strong class="text-[#0B1020]">process owner</strong> who writes and maintains its documents, a <strong class="text-[#0B1020]">reviewer</strong>, and an <strong class="text-[#0B1020]">approver</strong>.</p>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">The main path</h3>
    <ol class="mt-3 divide-y divide-gray-100 border border-gray-100 rounded-2xl overflow-hidden">
        @foreach ($stages as $stage)
            <li class="grid grid-cols-1 sm:grid-cols-[150px_1fr] gap-2 sm:gap-4 px-4 py-3.5">
                <div class="flex sm:flex-col items-center sm:items-start gap-2">
                    <x-help.status :status="$stage['status']" />
                    <span class="text-xs font-semibold text-gray-400">{{ $stage['who'] }}</span>
                </div>
                <p class="min-w-0">{{ $stage['text'] }}</p>
            </li>
        @endforeach
    </ol>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">When a document is rejected</h3>
    <p class="mt-2">Sending a document back with comments lets the process owner fix it. Rejecting it ends its journey:</p>
    <ul class="mt-3 space-y-3">
        <li class="flex flex-col sm:flex-row sm:items-start gap-2">
            <x-help.status status="Review not Passed" />
            <span class="min-w-0">The reviewer clicked Fail Review.</span>
        </li>
        <li class="flex flex-col sm:flex-row sm:items-start gap-2">
            <x-help.status status="Not Approved" />
            <span class="min-w-0">The approver clicked Not Approve.</span>
        </li>
    </ul>
    <p class="mt-3">Both are final. The document can't be edited or sent again. The reviewer or approver has to give a reason, which the process owner sees in the comments panel on the document's page.</p>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Other statuses you might see</h3>
    <ul class="mt-3 space-y-3">
        <li class="flex flex-col sm:flex-row sm:items-start gap-2">
            <x-help.status status="Superseded" />
            <span class="min-w-0">An older revision that a newer Active one has replaced.</span>
        </li>
        <li class="flex flex-col sm:flex-row sm:items-start gap-2">
            <x-help.status status="Archived" />
            <span class="min-w-0">Removed from the list. The person who archived it had to give a reason, which is kept in the audit trail.</span>
        </li>
    </ul>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">How you'll know it's your turn</h3>
    <p class="mt-2">OnePage emails the next person at each step:</p>
    <ul class="mt-2 list-disc pl-5 space-y-1">
        <li>Sent for review: the reviewer.</li>
        <li>Review passed: the approver and the process owner.</li>
        <li>Approved: the Document Controllers and the process owner.</li>
        <li>Sent back, failed or not approved: the process owner.</li>
    </ul>
    <p class="mt-2">Documents waiting for you also appear under <strong class="text-[#0B1020]">Action Requests</strong> on your <a href="{{ route('dashboard') }}" class="font-semibold text-[#575df9] underline">Dashboard</a>, grouped as Returned for Revision, Needs Your Review, Needs Your Approval and Needs Code Assignment.</p>
</section>

<x-help.callout>
    Until a revision is Active, only the section's process owner, reviewer and approver, plus Admins and Document Controllers, can open it. Everyone else sees the current Active revision.
</x-help.callout>

<p>Next: <a href="{{ route('help.show', 'send-for-review') }}" class="font-semibold text-[#575df9] underline">Send a System Procedure for review</a> or <a href="{{ route('help.show', 'review-or-approve') }}" class="font-semibold text-[#575df9] underline">Review or approve a System Procedure</a>.</p>
