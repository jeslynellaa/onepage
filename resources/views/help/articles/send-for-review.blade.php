<p>This is for <strong class="text-[#0B1020]">process owners</strong>. Only the process owner of a document's section can send it for review, and only while it's <x-help.status status="Draft" /> or <x-help.status status="For Revision" />.</p>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Steps</h3>
    <ol class="mt-4 space-y-5">
        <x-help.step number="1" title="Open the document">
            <p>Click <strong class="text-[#0B1020]">Documents</strong> <i class="fa-solid fa-file-lines text-gray-500" aria-hidden="true"></i> in the sidebar, choose <strong class="text-[#0B1020]">System Procedures</strong>, and open your document.</p>
            <p><a href="{{ route('document.system_procedures') }}" class="font-semibold text-[#575df9] underline">Go to System Procedures</a></p>
        </x-help.step>
        <x-help.step number="2" title="Check it one last time">
            <p>Read through the preview. Once you send it, you can't edit it while it's being reviewed. Click <x-help.ui icon="fa-pen">Edit</x-help.ui> if anything needs changing.</p>
        </x-help.step>
        <x-help.step number="3" title="Click Send for Review">
            <p>Click <x-help.ui tone="primary" icon="fa-paper-plane">Send for Review</x-help.ui> at the top right of the page. On a phone, it's the button pinned to the bottom of the screen.</p>
            <p>In the box that opens, click <x-help.ui tone="primary">Send for Review</x-help.ui> again to confirm.</p>
        </x-help.step>
        <x-help.step number="4" title="Done">
            <p>You'll see <strong class="text-[#0B1020]">Document sent for review.</strong> The status changes to <x-help.status status="For Review" /> and the reviewer gets an email.</p>
        </x-help.step>
    </ol>
</section>

<x-help.callout>
    Your <a href="{{ route('help.show', 'upload-e-signature') }}" class="font-semibold underline">e-signature</a> goes in the Prepared By box on the PDF once you send the document for review. Upload it first if you haven't.
</x-help.callout>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">If it's sent back with comments</h3>
    <p class="mt-2">You'll get an email, and the document shows under <strong class="text-[#0B1020]">Returned for Revision</strong> on your <a href="{{ route('dashboard') }}" class="font-semibold text-[#575df9] underline">Dashboard</a>. Its status is <x-help.status status="For Revision" />.</p>
    <ol class="mt-3 list-decimal pl-5 space-y-1">
        <li>Open the document and read the <strong class="text-[#0B1020]">Review Comments</strong> and <strong class="text-[#0B1020]">Approval Comments</strong> panels beside the document (below it on smaller screens). Comments are grouped by part of the document, such as Scope or Process Flowchart.</li>
        <li>Click <x-help.ui icon="fa-pen">Edit</x-help.ui> and make the changes.</li>
        <li>Click <x-help.ui tone="primary" icon="fa-paper-plane">Send for Review</x-help.ui> again. It goes back to the reviewer, even if the approver sent it back.</li>
    </ol>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">If it fails review or isn't approved</h3>
    <p class="mt-2">The status becomes <x-help.status status="Review not Passed" /> or <x-help.status status="Not Approved" />. This is final, and the document can't be edited or sent again. The reason is in the comments panel on the document's page.</p>
</section>

<p>See also: <a href="{{ route('help.show', 'document-workflow') }}" class="font-semibold text-[#575df9] underline">How a document moves through review and approval</a>.</p>
