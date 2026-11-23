<p>This is for the <strong class="text-[#0B1020]">reviewer</strong> and <strong class="text-[#0B1020]">approver</strong> of a section. Reviewers act on documents that are <x-help.status status="For Review" />. Approvers act on documents that are <x-help.status status="For Approval" />.</p>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Find documents waiting for you</h3>
    <p class="mt-2">You'll get an email when a document reaches you. It also appears under <strong class="text-[#0B1020]">Action Requests</strong> on your <a href="{{ route('dashboard') }}" class="font-semibold text-[#575df9] underline">Dashboard</a>, as <strong class="text-[#0B1020]">Needs Your Review</strong> or <strong class="text-[#0B1020]">Needs Your Approval</strong>. Click it to open the document.</p>
    <p class="mt-2">The bar at the top of the page says <em>"This document is waiting for your review."</em> or <em>"…waiting for your approval."</em> Read the document in the preview, or click <x-help.ui icon="fa-arrow-up-right-from-square">Open in New Tab</x-help.ui> for a bigger view.</p>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Choose one of three options</h3>

    <div class="mt-3 space-y-4">
        <div class="rounded-2xl border border-gray-100 p-4">
            <p class="flex flex-wrap items-center gap-2">
                <x-help.ui tone="primary" icon="fa-check">Pass Review</x-help.ui>
                <span class="text-gray-400">or</span>
                <x-help.ui tone="primary" icon="fa-check-double">Approve</x-help.ui>
            </p>
            <p class="mt-2"><strong class="text-[#0B1020]">The document is ready.</strong> Confirm in the box that opens.</p>
            <ul class="mt-2 list-disc pl-5 space-y-1">
                <li>A passed review goes to the approver.</li>
                <li>An approved document goes to <x-help.status status="Pending Code" />. It becomes Active once a Document Controller assigns its code.</li>
            </ul>
            <p class="mt-2">You can't change this decision afterwards.</p>
        </div>

        <div class="rounded-2xl border border-gray-100 p-4">
            <p><x-help.ui icon="fa-comment">Comment &amp; Send Back</x-help.ui></p>
            <p class="mt-2"><strong class="text-[#0B1020]">The document needs changes.</strong> This opens a comments page with a box for each part of the document: Title, Objective/s, Scope, Process Flowchart, Notes, Interfaces and Other Remarks. Fill in only the parts that need changes.</p>
            <ul class="mt-2 list-disc pl-5 space-y-1">
                <li><strong class="text-[#0B1020]">Save</strong> keeps your comments without sending them, so you can finish later.</li>
                <li><strong class="text-[#0B1020]">Send Back with Comments</strong> returns the document to the process owner as <x-help.status status="For Revision" />. You need at least one comment.</li>
            </ul>
            <p class="mt-2">After the process owner revises it, it goes back through review, then approval.</p>
        </div>

        <div class="rounded-2xl border border-red-100 bg-red-50/40 p-4">
            <p class="flex flex-wrap items-center gap-2">
                <x-help.ui tone="danger" icon="fa-xmark">Fail Review</x-help.ui>
                <span class="text-gray-400">or</span>
                <x-help.ui tone="danger" icon="fa-xmark">Not Approve</x-help.ui>
            </p>
            <p class="mt-2"><strong class="text-[#0B1020]">The document shouldn't go ahead at all.</strong> You have to give a reason, and the process owner sees it on the document.</p>
            <p class="mt-2">This is final. The document can't be revised or sent again.</p>
        </div>
    </div>
</section>

<x-help.callout tone="warning" title="Asking for changes? Use Comment & Send Back.">
    Fail Review and Not Approve end the document's journey for good. If the document could be fixed, send it back with comments instead.
</x-help.callout>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Your signature on the PDF</h3>
    <p class="mt-2">When you pass a review, your <a href="{{ route('help.show', 'upload-e-signature') }}" class="font-semibold text-[#575df9] underline">e-signature</a> goes in the Reviewed By box. When you approve, it goes in the Approved By box. Upload it first if you haven't.</p>
</section>

<p>See also: <a href="{{ route('help.show', 'document-workflow') }}" class="font-semibold text-[#575df9] underline">How a document moves through review and approval</a>.</p>
