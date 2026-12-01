<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Restricted Hospital Module</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4 font-sans antialiased">

    <div class="w-full max-w-lg bg-slate-800 border border-slate-700 rounded-2xl p-8 shadow-2xl text-center">
        <!-- Security Shield Badge -->
        <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-400 mb-5">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
            </svg>
        </div>

        <p class="text-xs font-mono font-bold tracking-widest text-rose-400 uppercase">HTTP 403 • Access Restricted</p>
        <h1 class="text-2xl font-bold text-white mt-1.5">Department Clearance Required</h1>

        <p class="text-xs text-slate-300 leading-relaxed mt-3">
            {{ $exception->getMessage() ?: 'Your assigned role does not have authorization to view or modify records in this hospital module.' }}
        </p>

        <!-- Current Session Context Box -->
        @auth
            <div class="mt-5 p-3.5 rounded-xl bg-slate-900/80 border border-slate-700/70 text-left text-xs flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-[11px]">Signed in as</p>
                    <p class="font-semibold text-white">{{ auth()->user()->name }}</p>
                </div>
                <div class="text-right">
                    <p class="text-slate-400 text-[11px]">Assigned Role</p>
                    <span class="px-2.5 py-0.5 rounded bg-teal-500/20 border border-teal-500/30 text-teal-300 font-mono font-bold text-[11px]">
                        {{ auth()->user()->role }}
                    </span>
                </div>
            </div>
        @endauth

        <!-- Navigation Actions -->
        <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3 text-xs font-semibold">
            <button type="button" onclick="window.history.back()"
                    class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-slate-700 hover:bg-slate-600 text-white transition">
                &larr; Go Back
            </button>

            <a href="{{ route('assets.index') }}"
               class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-teal-600 hover:bg-teal-500 text-white shadow-sm transition">
                Return to Hospital Operations
            </a>
        </div>

        <p class="mt-6 text-[11px] text-slate-500">
            Hospital Administration & ERP Security Policy • Contact System Admin to request role elevation.
        </p>
    </div>

</body>
</html>