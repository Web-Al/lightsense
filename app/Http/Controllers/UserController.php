<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('created_at')->get();

        return view('dashboard.users', compact('users'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
        ]);

        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'You cannot change your own role.']);
        }

        if ($user->role === 'admin' && $data['role'] !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['role' => 'There must be at least one administrator.']);
        }

        $user->update($data);

        Activity::record(
            'system',
            "Changed role of {$user->name} to {$user->role_label}",
            action: 'user_role_changed'
        );

        return back()->with('success', "{$user->name} is now {$user->role_label}.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['role' => 'You cannot delete your own account.']);
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['role' => 'There must be at least one administrator.']);
        }

        $name = $user->name;
        $user->delete();

        Activity::record(
            'system',
            "Removed user account '{$name}'",
            action: 'user_deleted'
        );

        return back()->with('success', "{$name} was deleted.");
    }
}
