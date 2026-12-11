<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital ERP — Authorized Access</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 text-slate-100 min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md bg-slate-800 border border-slate-700 rounded-2xl p-8 shadow-2xl">
        <div class="mb-6 text-center">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-teal-600/20 text-teal-400 mb-3 border border-teal-500/30">
                <span class="text-2xl">🏥</span>
            </div>
            <h1 class="text-xl font-bold tracking-tight text-white">Hospital Administration ERP</h1>
            <p class="text-xs text-slate-400 mt-1">Role-Based Access Management Portal</p>
        </div>

        @if(session('success'))
            <div class="mb-4 p-3 rounded-lg bg-emerald-950/50 border border-emerald-800 text-emerald-300 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-rose-950/50 border border-rose-800 text-rose-300 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.post') }}" method="POST" class="space-y-4 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-300 mb-1">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <div>
                <label class="block font-semibold text-slate-300 mb-1">Password</label>
                <input type="password" name="password" required
                       class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white focus:ring-1 focus:ring-teal-500 outline-none">
            </div>

            <div class="flex items-center justify-between text-[11px] text-slate-400">
                <label class="flex items-center gap-1.5 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded bg-slate-900 border-slate-700 text-teal-600 focus:ring-0">
                    <span>Keep me signed in</span>
                </label>
                <span class="text-slate-500">Local LAN Node</span>
            </div>

            <button type="submit" class="w-full py-2.5 bg-teal-600 hover:bg-teal-500 text-white font-semibold rounded-lg shadow-sm transition">
                Sign In to Department
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-700/60">
            <p class="text-[11px] text-slate-400 font-semibold mb-2">Demo Department Logins (Password: <code class="text-teal-400">password123</code>):</p>
            <div class="grid grid-cols-2 gap-2 text-[10px] text-slate-300 font-mono">
                <div class="bg-slate-900/80 p-2 rounded border border-slate-700/50">
                    <strong class="text-teal-400">ADMIN:</strong><br>admin@hospital.local
                </div>
                <div class="bg-slate-900/80 p-2 rounded border border-slate-700/50">
                    <strong class="text-teal-400">HR:</strong><br>hr@hospital.local
                </div>
                <div class="bg-slate-900/80 p-2 rounded border border-slate-700/50">
                    <strong class="text-teal-400">FINANCE:</strong><br>finance@hospital.local
                </div>
                <div class="bg-slate-900/80 p-2 rounded border border-slate-700/50">
                    <strong class="text-teal-400">STORE_MANAGER:</strong><br>biomed@hospital.local
                </div>
            </div>
        </div>
    </div>

</body>
</html>