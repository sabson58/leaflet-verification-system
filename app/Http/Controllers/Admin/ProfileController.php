<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('admin.profile.edit', ['user' => $request->user()->load('roles', 'permissions')]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'job_title' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $user->fill($data);
        $changes = $audit->diff($user);
        $user->save();
        $audit->log('profile.updated', 'Updated own profile', $user, ['changes' => $changes]);

        return back()->with('success', 'Profile updated.');
    }

    public function password(Request $request, AuditLogger $audit): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ]);

        $request->user()->forceFill(['password' => $request->input('password')])->save();
        $request->session()->regenerate();
        $audit->log('profile.password_changed', 'Changed own password', $request->user());

        return back()->with('success', 'Password changed successfully.');
    }
}
