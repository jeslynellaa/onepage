<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->get('query', '');
        // User has no CompanyScope, so limit results to the acting company explicitly.
        $users = \App\Models\User::where('company_id', \App\Support\CompanyContext::id())
            ->where(function ($q) use ($query) {
                $q->where('first_name', 'like', "%{$query}%")
                    ->orWhere('last_name', 'like', "%{$query}%")
                    ->orWhere('middle_name', 'like', "%{$query}%");
            })
            ->limit(10)
            ->get(['id','first_name','middle_name','last_name']);
        return response()->json($users);
    }

    /**
     * A profile carries the user's e-signature and the email their password resets go to, so
     * only its owner may view or change it. User has no CompanyScope, so without this any
     * logged-in user could open or edit anyone's profile, in any company, by changing the id.
     */
    private function authorizeOwnProfile(User $user): void
    {
        abort_unless($user->is(auth()->user()), 403);
    }

    public function profile(User $user)
    {
        $this->authorizeOwnProfile($user);

        return view('profile.edit', compact('user'));
    }

    public function update(User $user, Request $request)
    {
        $this->authorizeOwnProfile($user);

        $validated = $request->validate([
            'first_name' => ['required'],
            'middle_name' => ['nullable'],
            'last_name' => ['required'],
            'position' => ['required', 'string', 'max:255'],
            'username' => ['required', Rule::unique('users', 'username')->ignore(auth()->id())],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore(auth()->id())],
            'signature' => ['nullable', 'image', 'mimes:png', 'max:2048'],
        ]);

        // Update basic fields
        $user->update([
            'first_name'  => $validated['first_name'],
            'middle_name' => $validated['middle_name'],
            'last_name'   => $validated['last_name'],
            'position'    => $validated['position'],
            'username'    => $validated['username'],
            'email'       => $validated['email'],
        ]);

        if ($request->hasFile('signature'))
        {
            // The previous image is kept, not deleted, so the log below can always show which
            // signature file was on record before and after the change.
            $oldPath = $user->signature_path;

            $path = $request->file('signature')->store(
                'signatures',
                'public'
            );

            $user->update([
                'signature_path' => $path
            ]);

            ActivityLog::create([
                'action' => $oldPath ? 'replaced signature' : 'uploaded signature',
                'description' => $user->fullname().($oldPath ? ' replaced their e-signature.' : ' uploaded their e-signature.'),
                'remarks' => 'Previous file: '.($oldPath ?? 'none').'; new file: '.$path,
                'document_id' => $user->id,
                'document_type' => 'user',
                'user_id' => auth()->id(),
            ]);
        }

        return redirect()->back()->with('success', 'Profile updated.');
    }

    public function updatePassword(User $user, Request $request)
    {
        $this->authorizeOwnProfile($user);

        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = auth()->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors([
                'current_password' => 'Your current password is incorrect.',
            ])->withInput();
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return back()->with('success', 'Password changed successfully.');
    }
}

