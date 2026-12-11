<p>This is for <strong class="text-[#0B1020]">process owners</strong>. You can only create a System Procedure for a section you're the process owner of. Document Controllers can create one for any section.</p>

<p>If you don't see the <x-help.ui tone="primary" icon="fa-plus">Create Document</x-help.ui> button, you don't own a section yet. Ask your Admin to set you as a section's process owner.</p>

<x-help.callout tone="warning" title="Finish in one go">
    Nothing is saved until you click <strong>Complete and Submit Procedure</strong> at the bottom of the page. If you leave or refresh the page before then, what you've entered is lost.
</x-help.callout>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Steps</h3>
    <ol class="mt-4 space-y-5">
        <x-help.step number="1" title="Open the create page">
            <p>Click <strong class="text-[#0B1020]">Documents</strong> <i class="fa-solid fa-file-lines text-gray-500" aria-hidden="true"></i> in the sidebar, choose <strong class="text-[#0B1020]">System Procedures</strong>, then click <x-help.ui tone="primary" icon="fa-plus">Create Document</x-help.ui> at the top right.</p>
            <p><a href="{{ route('document.system_procedures') }}" class="font-semibold text-[#575df9] underline">Go to System Procedures</a></p>
        </x-help.step>

        <x-help.step number="2" title="Fill in the basic details">
            <p>Under <strong class="text-[#0B1020]">Basic Document Details</strong>, fill in every field:</p>
            <ul class="list-disc pl-5 space-y-1">
                <li><strong class="text-[#0B1020]">Document Title:</strong> the name of the procedure.</li>
                <li><strong class="text-[#0B1020]">Section No.:</strong> the section it belongs to. Only the sections you own are listed.</li>
                <li><strong class="text-[#0B1020]">Document Code:</strong> for example, SP-01.</li>
                <li><strong class="text-[#0B1020]">Justification / Objective of Change:</strong> why you're creating this procedure.</li>
                <li><strong class="text-[#0B1020]">Objective</strong> and <strong class="text-[#0B1020]">Scope:</strong> what the procedure is for and what it covers. To make a bullet list, start each line with a dash and a space (<code>- </code>).</li>
            </ul>
            <p>Leave <strong class="text-[#0B1020]">Revision No.</strong> alone. It's filled in when the document is approved.</p>
        </x-help.step>

        <x-help.step number="3" title="Define your terms (optional)">
            <p>Under <strong class="text-[#0B1020]">Definition of Terms</strong>, type a <strong class="text-[#0B1020]">Term</strong> and its <strong class="text-[#0B1020]">Definition</strong>, then click <x-help.ui>Add Term</x-help.ui>. Repeat for each term. To remove one, click <i class="fa-solid fa-xmark text-gray-500" aria-label="Remove"></i> on its row.</p>
        </x-help.step>

        <x-help.step number="4" title="Add the procedure steps">
            <p>Under <strong class="text-[#0B1020]">Procedural Matrix Builder</strong>, enter one step at a time:</p>
            <ul class="list-disc pl-5 space-y-1">
                <li><strong class="text-[#0B1020]">Responsibility:</strong> who does this step, such as Department Head.</li>
                <li><strong class="text-[#0B1020]">Activities:</strong> what they do.</li>
                <li><strong class="text-[#0B1020]">Note / Exceptions</strong> (optional): any extra detail. You can use bold, lists and other formatting here.</li>
                <li><strong class="text-[#0B1020]">Interfaces (References)</strong> (optional): documents used in this step. Pick a type, then type the document's code or name. Names used in earlier procedures are suggested as you type.</li>
                <li><strong class="text-[#0B1020]">Interfaces (Outputs)</strong> (optional): forms or records this step produces, entered the same way.</li>
            </ul>
            <p>Need more than three references or outputs? Click <strong class="text-[#0B1020]">Add Reference</strong> or <strong class="text-[#0B1020]">Add Process Output</strong>.</p>
            <p>Click <x-help.ui tone="blue">Add Step To Matrix</x-help.ui>. The step appears in the table below and the fields clear for the next one. You need at least one step.</p>
            <p>In the table, use the arrows beside the step number to change the order, <i class="fa-solid fa-pen text-gray-500" aria-label="Edit"></i> to edit a step (the button changes to <strong class="text-[#0B1020]">Update Matrix Step</strong>), or <i class="fa-solid fa-xmark text-gray-500" aria-label="Remove"></i> to remove it.</p>
        </x-help.step>

        <x-help.step number="5" title="Tag affected documents (optional)">
            <p>If this procedure changes other documents, list them under <strong class="text-[#0B1020]">Affected Documents Tagging</strong>. Choose the document, enter its revision number, briefly describe how it's affected, and click <x-help.ui>Add Row</x-help.ui>. Only Active documents are listed.</p>
        </x-help.step>

        <x-help.step number="6" title="Save it">
            <p>Click <x-help.ui tone="save">Complete and Submit Procedure</x-help.ui> at the bottom of the page. You'll see <strong class="text-[#0B1020]">New Document Created Successfully!</strong></p>
            <p>If a required field is missing, a message at the top of the page tells you what to fix.</p>
        </x-help.step>
    </ol>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">What happens next</h3>
    <p class="mt-2">Your procedure is saved as a <x-help.status status="Draft" />. Despite the button's name, it hasn't gone to the reviewer yet. You'll find it in the System Procedures list, where you can open it, check the preview and click <x-help.ui icon="fa-pen">Edit</x-help.ui> to make changes.</p>
    <p class="mt-2">When it's ready, <a href="{{ route('help.show', 'send-for-review') }}" class="font-semibold text-[#575df9] underline">send it for review</a>.</p>
</section>

<p>See also: <a href="{{ route('help.show', 'document-workflow') }}" class="font-semibold text-[#575df9] underline">How a document moves through review and approval</a>.</p>
