<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AdminUserController extends Controller
{
    public function index()
    {
        $users = User::orderByRaw("FIELD(role, 'ADMIN', 'HR', 'FINANCE', 'BIOMEDICAL')")
            ->orderBy('name')
            ->get();

        $stats = [
            'total_users'  => $users->count(),
            'active_users' => $users->where('is_active', true)->count(),
            'admin_count'  => $users->where('role', 'ADMIN')->count(),
            'staff_count'  => $users->where('role', '!=', 'ADMIN')->count(),
        ];

        return view('admin.users', compact('users', 'stats'));
    }

    /**
     * Create a new Hospital ERP User Account
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'role'     => 'required|in:ADMIN,HR,FINANCE,BIOMEDICAL',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name'      => $validated['name'],
            'email'     => strtolower($validated['email']),
            'role'      => $validated['role'],
            'password'  => Hash::make($validated['password']),
            'is_active' => true,
        ]);

        return back()->with('success', "User account created for {$validated['name']} ({$validated['role']}).");
    }

    /**
     * Update User Role & Active Status
     */
    public function updateRoleAndStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'role'      => 'required|in:ADMIN,HR,FINANCE,BIOMEDICAL',
            'is_active' => 'required|boolean',
        ]);

        // Prevent the currently logged-in Admin from locking themselves out
        if ($user->id === auth()->id() && (!$validated['is_active'] || $validated['role'] !== 'ADMIN')) {
            return back()->withErrors([
                'role' => 'Safety lock: You cannot deactivate or demote your own currently active ADMIN session.',
            ]);
        }

        $user->update([
            'role'      => $validated['role'],
            'is_active' => (bool) $validated['is_active'],
        ]);

        return back()->with('success', "Updated access profile for {$user->name}.");
    }

    /**
     * Force Password Reset by Administrator
     */
    public function resetPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'new_password' => 'required|string|min:8',
        ]);

        $user->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return back()->with('success', "Password reset successfully for {$user->name} ({$user->email}).");
    }
}