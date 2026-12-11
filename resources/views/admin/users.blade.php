@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">System Users & Role-Based Access Control</h2>
    <p class="text-xs text-slate-500 mt-0.5">Create departmental login accounts, assign system roles, suspend access, and reset staff passwords</p>
</div>

<!-- KPI Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Total System Accounts</p>
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ $stats['total_users'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Active Accounts</p>
        <p class="text-xl font-bold text-emerald-700 font-mono mt-1">{{ $stats['active_users'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">System Administrators</p>
        <p class="text-xl font-bold text-teal-700 font-mono mt-1">{{ $stats['admin_count'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Departmental Staff Users</p>
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ $stats['staff_count'] }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Left 2 Cols: User Accounts Directory & Inline Role / Password Controls -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Registered Hospital ERP Accounts</h3>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2.5">User & Email</th>
                        <th class="py-2.5">Role & Account Status</th>
                        <th class="py-2.5 text-right">Reset Password</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($users as $u)
                        <tr class="{{ !$u->is_active ? 'bg-slate-50 opacity-75' : '' }}">
                            <td class="py-3">
                                <span class="font-semibold text-slate-900">{{ $u->name }}</span>
                                @if($u->id === auth()->id())
                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-teal-100 text-teal-800 text-[10px] font-bold">You</span>
                                @endif
                                <span class="block text-[11px] font-mono text-slate-500">{{ $u->email }}</span>
                            </td>

                            <!-- Role & Status Update Form -->
                            <td class="py-3">
                                <form action="{{ route('admin.users.role', $u) }}" method="POST" class="flex flex-wrap items-center gap-1.5">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="border border-slate-300 rounded px-2 py-1 text-[11px] font-mono font-semibold">
                                        @foreach(['ADMIN', 'HR', 'FINANCE', 'STORE_MANAGER'] as $roleOption)
                                            <option value="{{ $roleOption }}" @selected($u->role === $roleOption)>{{ $roleOption }}</option>
                                        @endforeach
                                    </select>

                                    <select name="is_active" class="border border-slate-300 rounded px-2 py-1 text-[11px]">
                                        <option value="1" @selected($u->is_active)>Active</option>
                                        <option value="0" @selected(!$u->is_active)>Suspended</option>
                                    </select>

                                    <button type="submit" class="px-2.5 py-1 bg-slate-900 hover:bg-slate-800 text-white rounded text-[11px] font-semibold">
                                        Save
                                    </button>
                                </form>
                            </td>

                            <!-- Direct Password Reset Form -->
                            <td class="py-3 text-right">
                                <form action="{{ route('admin.users.password', $u) }}" method="POST" class="inline-flex items-center gap-1.5 justify-end">
                                    @csrf
                                    @method('PATCH')
                                    <input type="password" name="new_password" placeholder="New pass (min 8)" required minlength="8"
                                           class="w-32 border border-slate-300 rounded px-2 py-1 text-[11px] outline-none focus:ring-1 focus:ring-teal-500">
                                    <button type="submit" class="px-2.5 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded text-[11px] font-semibold">
                                        Reset
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right Col: Create New User Account -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h3 class="text-sm font-bold text-slate-900 mb-1">+ Provision New User Account</h3>
        <p class="text-[11px] text-slate-500 mb-4">Grant system access scoped to a specific hospital department role.</p>

        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Full Name</label>
                <input type="text" name="name" placeholder="e.g. W/rt Hanna Girma" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Hospital Login Email</label>
                <input type="email" name="email" placeholder="hanna.hr@hospital.local" required
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500 font-mono">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Assigned Department Role</label>
                <select name="role" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    <option value="HR">HR — HRM, Employee Dossiers & Attendance</option>
                    <option value="FINANCE">FINANCE — Payroll, Procurement, Cashier & Credit</option>
                    <option value="STORE_MANAGER">STORE_MANAGER — Assets, Store & Maintenance</option>
                    <option value="ADMIN">ADMIN — Full Hospital ERP Access</option>
                </select>
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Initial Password (Min 8 chars)</label>
                <input type="password" name="password" placeholder="••••••••" required minlength="8"
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
            </div>

            <div>
                <label class="block font-semibold text-slate-700 mb-1">Confirm Password</label>
                <input type="password" name="password_confirmation" placeholder="••••••••" required minlength="8"
                       class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
            </div>

            <button type="submit" class="w-full py-2.5 bg-teal-700 hover:bg-teal-800 text-white font-semibold rounded-lg shadow-sm transition">
                Create Hospital User Account
            </button>
        </form>
    </div>
</div>
@endsection