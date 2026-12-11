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
        $users = User::orderByRaw("FIELD(role, 'ADMIN', 'HR', 'FINANCE', 'STORE_MANAGER')")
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
            'role'     => 'required|in:ADMIN,HR,FINANCE,STORE_MANAGER',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name'      => $validated['name'],
            'email'     => strtolower($validated['email']),
            'role'      => $validated['role'],
            'password'  => Hash::make($validated['password']),
            'is_active' => true,
        ]);
        \App\Models\ActivityAuditLog::record(
    'ROLE_SECURITY_CHANGE',
    'New Hospital User Account Provisioned',
    "Created account for {$validated['name']} ({$validated['email']}) with role {$validated['role']}."
);

        return back()->with('success', "User account created for {$validated['name']} ({$validated['role']}).");
    }

    /**
     * Update User Role & Active Status
     */
    public function updateRoleAndStatus(Request $request, User $user)
    {
        $validated = $request->validate([
            'role'      => 'required|in:ADMIN,HR,FINANCE,STORE_MANAGER',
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
        \App\Models\ActivityAuditLog::record(
    'ROLE_SECURITY_CHANGE',
    'User Role / Access Status Modified',
    "Updated {$user->name} ({$user->email}) to Role: {$validated['role']}, Active: " . ($validated['is_active'] ? 'Yes' : 'Suspended') . "."
);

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
        \App\Models\ActivityAuditLog::record(
    'ROLE_SECURITY_CHANGE',
    'Administrative Password Reset',
    "Forced password reset executed for {$user->name} ({$user->email})."
);
        return back()->with('success', "Password reset successfully for {$user->name} ({$user->email}).");
    }
    public function auditLogs(Request $request)
    {
        $logs = \App\Models\ActivityAuditLog::query()
            ->when($request->filled('category'), fn($q) => $q->where('event_category', $request->category))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('action_title', 'like', "%{$request->search}%")
                  ->orWhere('details', 'like', "%{$request->search}%")
                  ->orWhere('actor_name', 'like', "%{$request->search}%");
            })
            ->latest()
            ->paginate(25);

        $counts = [
            'all'        => \App\Models\ActivityAuditLog::count(),
            'attendance' => \App\Models\ActivityAuditLog::where('event_category', 'ATTENDANCE_OVERRIDE')->count(),
            'payroll'    => \App\Models\ActivityAuditLog::where('event_category', 'PAYROLL_RUN')->count(),
            'security'   => \App\Models\ActivityAuditLog::where('event_category', 'ROLE_SECURITY_CHANGE')->count(),
        ];

        return view('admin.audit_logs', compact('logs', 'counts'));
    }
}