<p>Upload your signature once. OnePage then adds it to System Procedure PDFs when you prepare, review or approve them, marked <em>(e-signed)</em>.</p>

<div>
    <a href="{{ route('profile.edit', auth()->user()) }}" class="inline-flex items-center gap-2 rounded-xl bg-[#575df9] px-4 py-2 text-sm font-bold text-white hover:bg-[#464bd4] transition-colors">
        <i class="fa-solid fa-user text-xs" aria-hidden="true"></i>Go to my profile
    </a>
</div>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Before you start</h3>
    <ul class="mt-2 list-disc pl-5 space-y-1">
        <li><strong class="text-[#0B1020]">PNG file only.</strong> JPG, PDF and Word files are rejected.</li>
        <li><strong class="text-[#0B1020]">2 MB or smaller.</strong> A cropped signature is usually far below this.</li>
        <li><strong class="text-[#0B1020]">Transparent background works best.</strong> Sign in dark ink on white paper, scan or photograph it, then remove the white background.</li>
        <li><strong class="text-[#0B1020]">Crop close to the ink.</strong> The PDF prints your signature about 1 cm tall, so empty space around it makes it look small.</li>
    </ul>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Steps</h3>
    <ol class="mt-4 space-y-5">
        <x-help.step number="1" title="Open your profile">
            <p>Click the person icon <i class="fa-solid fa-user text-[#8B93A7]" aria-label="person icon"></i> at the top right of any page, next to the logout button.</p>
            <x-help.shot src="e-signature/step-1-profile-icon.png" alt="The top right of the page header, with the person icon circled next to the logout icon." />
        </x-help.step>
        <x-help.step number="2" title='Find "Upload Signature (PNG only)"'>
            <p>It's below your name, username and email. If you haven't uploaded a signature yet, the box there says <strong class="text-[#0B1020]">No signature uploaded yet</strong>.</p>
            <x-help.shot src="e-signature/step-2-signature-section.png" alt="The Upload Signature (PNG only) section of the Edit User Profile page, circled, below the Email Address field." caption="This account already has a signature, so it shows in the box." />
        </x-help.step>
        <x-help.step number="3" title="Choose your file">
            <p>Click <x-help.ui>Choose File</x-help.ui>, select your PNG, and click <strong class="text-[#0B1020]">Open</strong>. The file name appears next to the button.</p>
            <x-help.shot src="e-signature/step-3-choose-file.png" alt="The Choose File button circled, next to the text No file chosen." />
        </x-help.step>
        <x-help.step number="4" title="Save">
            <p>Click <x-help.ui tone="save">Save Changes</x-help.ui>.</p>
            <x-help.shot src="e-signature/step-4-save-changes.png" alt="The green Save Changes button, circled." />
            <x-help.callout>
                Save Changes saves your whole profile, so <strong>Given Name, Last Name, User Name and Email Address</strong> must all be filled in, or the signature won't save.
            </x-help.callout>
        </x-help.step>
        <x-help.step number="5" title="Check that it saved">
            <p>The page reloads with <strong class="text-[#0B1020]">Profile updated.</strong> at the top.</p>
            <x-help.shot src="e-signature/step-5-profile-updated.png" alt="The green Profile updated. message at the top of the page, circled." />
            <p>Scroll down to see your signature where it said "No signature uploaded yet".</p>
            <x-help.shot src="e-signature/step-5-saved-signature.png" alt="The Upload Signature section showing the saved signature, circled." caption="Sample signature shown." />
            <p>"No file chosen" next to the button afterwards is normal. Your signature is already saved.</p>
        </x-help.step>
    </ol>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Where your signature appears</h3>
    <p class="mt-2">In the Prepared By / Reviewed By / Approved By block at the end of System Procedure PDFs. It's added once you finish your part:</p>
    <ul class="mt-2 list-disc pl-5 space-y-1">
        <li><strong class="text-[#0B1020]">Process owner:</strong> after sending the document for review</li>
        <li><strong class="text-[#0B1020]">Reviewer:</strong> after the review passes</li>
        <li><strong class="text-[#0B1020]">Approver:</strong> after approving it</li>
    </ul>
    <p class="mt-2">Word downloads leave signatures out on purpose, because anyone could edit that file.</p>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Changing your signature</h3>
    <p class="mt-2">Repeat steps 3 to 5 with a new PNG. The new file replaces the old one.</p>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">If it doesn't work</h3>
    <p class="mt-2">Errors appear in a red box at the top of the profile page.</p>
    <dl class="mt-3 space-y-3">
        <div>
            <dt class="font-semibold text-[#0B1020]">"The signature field must be a file of type: png."</dt>
            <dd>Your file is a JPG, PDF or another format. Save or export it as PNG and upload it again.</dd>
        </div>
        <div>
            <dt class="font-semibold text-[#0B1020]">"The signature field must not be greater than 2048 kilobytes."</dt>
            <dd>The image is too large. Crop it to just your signature or make it smaller.</dd>
        </div>
        <div>
            <dt class="font-semibold text-[#0B1020]">A white box shows behind your signature on the PDF</dt>
            <dd>The PNG still has a white background. Remove it with a background-remover tool and upload the new file.</dd>
        </div>
    </dl>
</section>
