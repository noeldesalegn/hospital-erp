<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payslip — {{ $employee->emp_code }} ({{ $periodMonth }})</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; padding: 0 !important; }
            .slip-container { box-shadow: none !important; border: 1px solid #cbd5e1 !important; max-width: 100% !important; }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen py-8 px-4 font-sans antialiased">

    <!-- Top Screen Action Bar (Hidden on Print) -->
    <div class="max-w-3xl mx-auto mb-4 flex items-center justify-between no-print">
        <a href="{{ route('payroll.index') }}" class="px-3.5 py-2 bg-white border border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-lg shadow-sm">
            &larr; Back to Payroll Register
        </a>
        <button type="button" onclick="window.print()" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm">
            🖨️ Print Official Payslip
        </button>
    </div>

    <!-- Official Hospital Payslip Container -->
    <div class="slip-container max-w-3xl mx-auto bg-white rounded-xl border border-slate-300 shadow-lg overflow-hidden">

        <!-- Institutional Header -->
        <div class="bg-slate-900 text-white px-8 py-6 border-b-4 border-amber-500 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-[10px] font-mono uppercase tracking-widest text-amber-400">Hospital Administration & Finance Directorate</p>
                <h1 class="text-xl font-bold tracking-tight mt-0.5">OFFICIAL EMPLOYEE PAYSLIP</h1>
                <p class="text-xs text-slate-300 mt-0.5">Pay Period: <strong class="text-white font-mono">{{ \Carbon\Carbon::parse($periodMonth . '-01')->format('F Y') }}</strong></p>
            </div>
            <div class="text-left sm:text-right text-xs">
                <p class="text-slate-400 text-[10px] uppercase">Voucher Ref</p>
                <p class="font-mono font-bold text-amber-400 text-sm">PAY-{{ str_replace('-', '', $periodMonth) }}-{{ $employee->emp_code }}</p>
                <p class="text-[11px] text-slate-300 mt-1">Issued: {{ now()->format('Y-m-d') }}</p>
            </div>
        </div>

        <!-- Employee Identification & Attendance Grid -->
        <div class="p-8 border-b border-slate-200 bg-slate-50/70 grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
            <div class="space-y-1.5">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Employee Profile</p>
                <p class="text-base font-bold text-slate-900">{{ $employee->full_name }}</p>
                <p><span class="text-slate-500">Staff ID / Biometric PIN:</span> <strong class="font-mono">{{ $employee->emp_code }} / #{{ $employee->biometric_pin }}</strong></p>
                <p><span class="text-slate-500">Department:</span> <strong>{{ $employee->department->name ?? 'General' }}</strong></p>
                <p><span class="text-slate-500">Designation:</span> {{ $employee->job_title }} ({{ $employee->employment_type }})</p>
            </div>

            <div class="space-y-1.5 sm:border-l sm:border-slate-200 sm:pl-6">
                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Timekeeping & Shift Basis</p>
                <p><span class="text-slate-500">Assigned Shift Mode:</span> <strong class="font-mono">{{ $employee->shift_mode }}</strong></p>
                <p><span class="text-slate-500">Logged Duty Shifts:</span> <strong class="font-mono">{{ $attendanceSummary['days_logged'] }} shifts</strong></p>
                <p><span class="text-slate-500">Total Worked Hours:</span> <strong class="font-mono">{{ number_format($attendanceSummary['regular_hours'], 2) }} hrs</strong></p>
                <p><span class="text-slate-500">Approved Overtime Hours:</span> <strong class="font-mono text-teal-700">{{ number_format($attendanceSummary['overtime_hours'], 2) }} hrs</strong></p>
            </div>
        </div>

        <!-- Earnings & Statutory Deductions Side-by-Side Table -->
        <div class="p-8 grid grid-cols-1 sm:grid-cols-2 gap-8 text-xs">
            <!-- Left: Earnings -->
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 pb-2 border-b-2 border-slate-800 mb-3">
                    Earnings & Allowances
                </h2>
                <table class="w-full">
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-2 text-slate-600">Monthly Base Salary</td>
                            <td class="py-2 text-right font-mono font-semibold">{{ number_format($payslip['base_salary'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="py-2 text-slate-600">Overtime & Duty Call Pay</td>
                            <td class="py-2 text-right font-mono font-semibold">{{ number_format($payslip['overtime_pay'], 2) }}</td>
                        </tr>
                        <tr class="bg-slate-50 font-bold text-slate-900">
                            <td class="py-2.5 px-2">GROSS EARNINGS</td>
                            <td class="py-2.5 px-2 text-right font-mono">{{ number_format($payslip['gross_pay'], 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Right: Deductions -->
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800 pb-2 border-b-2 border-slate-800 mb-3">
                    Statutory Deductions
                </h2>
                <table class="w-full">
                    <tbody class="divide-y divide-slate-100">
                        <tr>
                            <td class="py-2 text-slate-600">Employment Income Tax</td>
                            <td class="py-2 text-right font-mono font-semibold text-rose-700">- {{ number_format($payslip['income_tax'], 2) }}</td>
                        </tr>
                        <tr>
                            <td class="py-2 text-slate-600">Employee Pension ({{ $empPensionPct }}%)</td>
                            <td class="py-2 text-right font-mono font-semibold text-rose-700">- {{ number_format($payslip['employee_pension'], 2) }}</td>
                        </tr>
                        <tr class="bg-slate-50 font-bold text-slate-900">
                            <td class="py-2.5 px-2">TOTAL DEDUCTIONS</td>
                            <td class="py-2.5 px-2 text-right font-mono text-rose-700">
                                - {{ number_format($payslip['income_tax'] + $payslip['employee_pension'], 2) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Net Take-Home Pay & Employer Contribution Footer -->
        <div class="px-8 pb-8">
            <div class="p-5 rounded-xl bg-slate-900 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-l-4 border-amber-500">
                <div>
                    <p class="text-[10px] font-mono uppercase tracking-wider text-amber-400">Net Take-Home Salary Payable</p>
                    <p class="text-[11px] text-slate-300 mt-0.5">
                        Employer Statutory Pension Contribution ({{ $employerPensionPct }}%): <strong class="font-mono text-white">{{ number_format($payslip['employer_pension'], 2) }}</strong>
                    </p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="text-2xl font-bold font-mono tracking-tight text-white">
                        {{ number_format($payslip['net_pay'], 2) }}
                    </p>
                </div>
            </div>

            <!-- Dual Signature Verification Strip -->
            <div class="mt-10 pt-6 border-t border-slate-200 grid grid-cols-3 gap-6 text-[11px] text-slate-500 text-center">
                <div>
                    <div class="border-b border-slate-400 h-8 mb-1.5"></div>
                    <p class="font-semibold text-slate-700">Prepared By (Payroll Officer)</p>
                </div>
                <div>
                    <div class="border-b border-slate-400 h-8 mb-1.5"></div>
                    <p class="font-semibold text-slate-700">Approved By (Finance Director)</p>
                </div>
                <div>
                    <div class="border-b border-slate-400 h-8 mb-1.5"></div>
                    <p class="font-semibold text-slate-700">Employee Signature & Date</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>