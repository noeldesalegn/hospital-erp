<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Administration & ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
    <style>
        @media print {
            aside, form, button, .no-print {
                display: none !important;
            }
            main {
                padding: 0 !important;
                max-height: none !important;
                overflow: visible !important;
            }
            body {
                background: #ffffff !important;
            }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex font-sans antialiased">

    <!-- Global Hospital Sidebar with RBAC Filtering -->
    <aside class="w-64 bg-slate-900 text-slate-300 flex-shrink-0 flex flex-col justify-between min-h-screen border-r border-slate-800">
        <div>
            <div class="p-4 border-b border-slate-800 bg-slate-950/40">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h1 class="text-sm font-bold text-white tracking-wide">HOSPITAL ERP</h1>
                </div>
                <div class="mt-2 text-[11px] text-slate-400 flex items-center justify-between">
                    <span>Role: <strong class="text-teal-400 font-mono">{{ auth()->user()->role ?? 'GUEST' }}</strong></span>
                    <span class="text-[10px] bg-slate-800 px-1.5 py-0.5 rounded text-slate-300">{{ auth()->user()->name ?? '' }}</span>
                </div>
            </div>

            <nav class="p-3 space-y-1 text-xs">
                <a href="{{ route('dashboard') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition mb-2 {{ request()->routeIs('dashboard') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                    <span>📈</span>
                    <span>Executive Dashboard</span>
                </a>
                <!-- Admin Only Section -->
                @if(auth()->user()->role === 'ADMIN')
                    <div class="pt-3 pb-1">
                        <p class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-wider">System Administration</p>
                    </div>

                    <a href="{{ route('admin.users.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('admin.users.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>🔐</span>
                        <span>Users & Role Access</span>
                    </a>
                    <a href="{{ route('admin.audit.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('admin.audit.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>📜</span>
                        <span>Activity & Audit Logs</span>
                    </a>
                @endif
                @if(auth()->user()->hasRole('HR'))
                    <a href="{{ route('hrm.employees.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('hrm.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>👥</span>
                        <span>HRM & Employee Dossier</span>
                    </a>

                    <a href="{{ route('attendance.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('attendance.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>⏱️</span>
                        <span>Biometric & Attendance</span>
                    </a>
                @endif

                @if(auth()->user()->hasRole('FINANCE'))
                    <a href="{{ route('payroll.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('payroll.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>💳</span>
                        <span>Payroll & Tax Engine</span>
                    </a>

                    <a href="{{ route('procurement.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('procurement.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>📦</span>
                        <span>Procurement & Supply</span>
                    </a>

                    <a href="{{ route('finance.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('finance.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>📊</span>
                        <span>Finance, Cashier & Credit</span>
                    </a>
                @endif

                @if(auth()->user()->hasRole('STORE_MANAGER'))
                    <a href="{{ route('assets.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('assets.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>🏷️</span>
                        <span>Fixed Assets & Barcodes</span>
                    </a>

                    <a href="{{ route('inventory.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('inventory.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>🏥</span>
                        <span>Store & Inventory</span>
                    </a>

                    <a href="{{ route('operations.index') }}" 
                       class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('operations.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                        <span>🛡️</span>
                        <span>Fleet, Facility & Incidents</span>
                    </a>
                    <a href="{{ route('correspondence.index') }}" 
                   class="flex items-center gap-2.5 px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('correspondence.*') ? 'bg-teal-600 text-white shadow-sm' : 'hover:bg-slate-800 hover:text-white' }}">
                    <span>📨</span>
                    <span>Letters & Memo Registry</span>
                </a>
                @endif
            </nav>
        </div>

        <!-- User Logout Panel -->
        <div class="p-3 border-t border-slate-800 text-[11px] text-slate-400">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 bg-slate-800 hover:bg-rose-900/60 hover:text-rose-200 text-slate-300 font-semibold rounded-lg transition">
                    <span>🚪</span>
                    <span>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Content Area -->
    <main class="flex-1 p-8 overflow-y-auto max-h-screen">
        @if(session('success'))
            <div class="mb-5 p-3.5 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between">
                <span>✓ {{ session('success') }}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 p-3.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                <p class="font-bold mb-1">Please review the submission:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    @stack('scripts')
</body>
</html>