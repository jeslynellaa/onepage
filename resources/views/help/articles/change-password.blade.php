<p>You can change your password any time from your profile.</p>

<div>
    <a href="{{ route('profile.edit', auth()->user()) }}" class="inline-flex items-center gap-2 rounded-xl bg-[#575df9] px-4 py-2 text-sm font-bold text-white hover:bg-[#464bd4] transition-colors">
        <i class="fa-solid fa-user text-xs" aria-hidden="true"></i>Go to my profile
    </a>
</div>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">Steps</h3>
    <ol class="mt-4 space-y-5">
        <x-help.step number="1" title="Open your profile">
            <p>Click the person icon <i class="fa-solid fa-user text-[#8B93A7]" aria-label="person icon"></i> at the top right of any page.</p>
        </x-help.step>
        <x-help.step number="2" title="Scroll to the second box">
            <p>The password fields are in their own box below your profile details.</p>
        </x-help.step>
        <x-help.step number="3" title="Fill in the three fields">
            <ul class="list-disc pl-5 space-y-1">
                <li><strong class="text-[#0B1020]">Current Password:</strong> the one you use now.</li>
                <li><strong class="text-[#0B1020]">New Password:</strong> at least 8 characters.</li>
                <li><strong class="text-[#0B1020]">Confirm New Password:</strong> type the new password again.</li>
            </ul>
            <p>Click the eye icon <i class="fa-regular fa-eye text-gray-600" aria-label="eye icon"></i> beside a field to check what you typed.</p>
        </x-help.step>
        <x-help.step number="4" title="Save">
            <p>Click <x-help.ui tone="blue">Change Password</x-help.ui>. You'll see <strong class="text-[#0B1020]">Password changed successfully.</strong> Use the new password next time you log in.</p>
        </x-help.step>
    </ol>
</section>

<section>
    <h3 class="font-bold text-[#0B1020] text-base">If it doesn't work</h3>
    <dl class="mt-3 space-y-3">
        <div>
            <dt class="font-semibold text-[#0B1020]">"Your current password is incorrect."</dt>
            <dd>Check the Current Password field, including capital letters.</dd>
        </div>
        <div>
            <dt class="font-semibold text-[#0B1020]">"The password field confirmation does not match."</dt>
            <dd>New Password and Confirm New Password are different. Type them again.</dd>
        </div>
        <div>
            <dt class="font-semibold text-[#0B1020]">"The password field must be at least 8 characters."</dt>
            <dd>Choose a longer new password.</dd>
        </div>
    </dl>
</section>

<x-help.callout title="Forgot your current password?">
    Log out, then click <strong>Forgot password?</strong> on the login page. OnePage emails you a link to set a new one.
</x-help.callout>
