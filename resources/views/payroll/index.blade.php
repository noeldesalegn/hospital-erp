@extends('layouts.app')

@section('content')
<!-- Page Header -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Configurable Payroll & Tax Engine</h2>
        <p class="text-xs text-slate-500 mt-0.5">Automated gross-to-net computation with dynamic bracket evaluation, pension deductions, and printable individual payslips</p>
    </div>

    <div class="flex flex-wrap items-center gap-2 no-print">
        <a href="{{ route('reports.payroll.csv', [
            'period_month' => $period ?? now()->format('Y-m'),
            'employee_pension_pct' => $empPension ?? 7,
            'employer_pension_pct' => $employerPension ?? 11
        ]) }}" class="px-3.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
            ⬇ Export Payroll CSV
        </a>
        <button type="button" onclick="window.print()" class="px-3.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm transition">
            🖨️ Print Register
        </button>
    </div>
</div>

<!-- Top Configuration Grid (Hidden when printing) -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6 no-print">
    <!-- Active Tax Brackets (Editable) -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Active Income Tax Brackets (PAYE)</h3>
                <p class="text-[11px] text-slate-500">Edit salary bands directly or sync with Proclamation No. 1395/2025.</p>
            </div>
            <div class="flex items-center gap-2">
                <form action="{{ route('payroll.brackets.sync') }}" method="POST"
                      onsubmit="return confirm('Replace current brackets with Proclamation No. 1395/2025 rates?');">
                    @csrf
                    <button type="submit" class="px-2.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold rounded-lg shadow-sm">
                        ⚡ Sync Proc. 1395/2025
                    </button>
                </form>
                <button type="button" onclick="document.getElementById('add-bracket-row').classList.toggle('hidden')"
                        class="px-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-[11px] font-semibold rounded-lg">
                    + Add Band
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2">From (ETB)</th>
                        <th class="py-2">To (ETB)</th>
                        <th class="py-2">Rate (%)</th>
                        <th class="py-2">Quick Deduction</th>
                        <th class="py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <!-- Collapsible New Bracket Row -->
                    <tr id="add-bracket-row" class="hidden bg-teal-50/60">
                        <form action="{{ route('payroll.brackets.store') }}" method="POST">
                            @csrf
                            <td class="py-2 pr-1"><input type="number" step="0.01" name="min_salary" placeholder="0.00" required class="w-24 border border-slate-300 rounded px-2 py-1 font-mono bg-white"></td>
                            <td class="py-2 pr-1"><input type="number" step="0.01" name="max_salary" placeholder="Blank = Over" class="w-28 border border-slate-300 rounded px-2 py-1 font-mono bg-white"></td>
                            <td class="py-2 pr-1"><input type="number" step="0.01" name="rate_percent" placeholder="15" required class="w-16 border border-slate-300 rounded px-2 py-1 font-mono bg-white"></td>
                            <td class="py-2 pr-1"><input type="number" step="0.01" name="deduction" placeholder="300.00" required class="w-24 border border-slate-300 rounded px-2 py-1 font-mono bg-white"></td>
                            <td class="py-2 text-right"><button type="submit" class="px-2.5 py-1 bg-teal-700 text-white rounded font-semibold">Save</button></td>
                        </form>
                    </tr>

                    @foreach($brackets as $b)
                        <tr>
                            <form action="{{ route('payroll.brackets.update', $b->id) }}" method="POST">
                                @csrf
                                @method('PUT')
                                <td class="py-2 pr-1">
                                    <input type="number" step="0.01" name="min_salary" value="{{ $b->min_salary }}" required class="w-24 border border-slate-200 focus:border-teal-500 rounded px-2 py-1 font-mono">
                                </td>
                                <td class="py-2 pr-1">
                                    <input type="number" step="0.01" name="max_salary" value="{{ $b->max_salary }}" placeholder="Over" class="w-28 border border-slate-200 focus:border-teal-500 rounded px-2 py-1 font-mono">
                                </td>
                                <td class="py-2 pr-1">
                                    <input type="number" step="0.01" name="rate_percent" value="{{ $b->rate_percent }}" required class="w-16 border border-slate-200 focus:border-teal-500 rounded px-2 py-1 font-mono font-bold text-teal-700">
                                </td>
                                <td class="py-2 pr-1">
                                    <input type="number" step="0.01" name="deduction" value="{{ $b->deduction }}" required class="w-24 border border-slate-200 focus:border-teal-500 rounded px-2 py-1 font-mono">
                                </td>
                                <td class="py-2 text-right whitespace-nowrap space-x-1">
                                    <button type="submit" class="px-2 py-1 bg-slate-100 hover:bg-teal-700 hover:text-white text-slate-700 rounded text-[11px] font-semibold transition">
                                        Update
                                    </button>
                            </form>
                                    <form action="{{ route('payroll.brackets.destroy', $b->id) }}" method="POST" class="inline"
                                          onsubmit="return confirm('Delete this tax bracket?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded text-[11px] font-semibold">
                                            ✕
                                        </button>
                                    </form>
                                </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Generate Monthly Payroll Run -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm h-fit">
        <h3 class="text-sm font-bold text-slate-900 mb-1">Run Monthly Payroll</h3>
        <p class="text-[11px] text-slate-500 mb-4">Calculates net salaries, overtime, and pension deductions.</p>

        <form action="{{ route('payroll.run.generate') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Period Month (YYYY-MM)</label>
                <input type="month" name="period_month" value="{{ $period ?? date('Y-m') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
            </div>

            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Employee Pension (%)</label>
                    <input type="number" step="0.1" name="employee_pension_pct" value="{{ $empPension ?? 7.0 }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Employer Pension (%)</label>
                    <input type="number" step="0.1" name="employer_pension_pct" value="{{ $employerPension ?? 11.0 }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-semibold rounded-lg shadow-sm transition">
                Compute All Hospital Payslips
            </button>
        </form>
    </div>
</div>

<!-- Payroll Run Results Sheet -->
@if(!empty($payslips))
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">Hospital Payroll Register — {{ $period ?? date('Y-m') }}</h3>
                <p class="text-[11px] text-slate-500">Generated using active bracket formulas and biometric overtime hours</p>
            </div>
            <button type="button" onclick="window.print()" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg no-print">
                Print Register
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2">Employee</th>
                        <th class="py-2">Base Salary</th>
                        <th class="py-2">OT Hours</th>
                        <th class="py-2">Gross Total</th>
                        <th class="py-2">Income Tax</th>
                        <th class="py-2">Employee Pension ({{ $empPension ?? 7 }}%)</th>
                        <th class="py-2">Employer Pension ({{ $employerPension ?? 11 }}%)</th>
                        <th class="py-2 text-right">Net Payable</th>
                        <th class="py-2 text-right no-print">Payslip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($payslips as $item)
                        <tr class="hover:bg-slate-50/80">
                            <td class="py-3 font-semibold text-slate-900">
                                {{ $item['employee']->full_name }}
                                <span class="block text-[10px] text-slate-400 font-mono">{{ $item['employee']->emp_code }}</span>
                            </td>
                            <td class="py-3 font-mono">{{ number_format($item['base_salary'], 2) }}</td>
                            <td class="py-3 font-mono">{{ $item['overtime_hours'] }}h</td>
                            <td class="py-3 font-mono font-semibold">{{ number_format($item['gross_pay'], 2) }}</td>
                            <td class="py-3 font-mono text-rose-600">-{{ number_format($item['income_tax'], 2) }}</td>
                            <td class="py-3 font-mono text-rose-600">-{{ number_format($item['employee_pension'], 2) }}</td>
                            <td class="py-3 font-mono text-slate-500">+{{ number_format($item['employer_pension'], 2) }}</td>
                            <td class="py-3 text-right font-mono font-bold text-emerald-700 text-sm">
                                {{ number_format($item['net_pay'], 2) }}
                            </td>
                            <td class="py-3 text-right no-print">
                                <a href="{{ route('payroll.payslip', [
                                    'employee' => $item['employee']->id,
                                    'period_month' => $period ?? now()->format('Y-m'),
                                    'employee_pension_pct' => $empPension ?? 7,
                                    'employer_pension_pct' => $employerPension ?? 11
                                ]) }}" target="_blank"
                                   class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-900 hover:bg-teal-700 text-white rounded text-[11px] font-semibold transition">
                                    🖨️ Slip
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection