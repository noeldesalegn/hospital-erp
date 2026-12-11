<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Exit Clearance — {{ $clearance->clearance_no }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        @media print {
            .no-print { display: none !important; }
            body {
                background: #fff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .a4-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 font-sans antialiased">

    <!-- Top Action Bar (Hidden when printing) -->
    <div class="no-print max-w-4xl mx-auto my-4 px-4 flex items-center justify-between">
        <a href="{{ route('hrm.employees.clearance.form', $clearance->employee) }}"
           class="px-3.5 py-2 bg-white border border-slate-300 rounded-lg text-xs font-semibold text-slate-700 hover:bg-slate-50">
            ← Edit Clearance Details
        </a>
        <div class="flex items-center gap-2">
            <button onclick="window.print()"
                    class="px-5 py-2 bg-slate-900 hover:bg-teal-700 text-white rounded-lg text-xs font-bold shadow">
                🖨️ Print Full-Page Clearance (A4)
            </button>
        </div>
    </div>

    <!-- Full-Sized A4 Official Clearance Document -->
    <div class="a4-sheet relative overflow-hidden max-w-4xl mx-auto my-4 bg-white border border-slate-300 shadow-lg p-10 min-h-[275mm] flex flex-col justify-between">

        <!-- Centered Background Watermark Layer -->
        <div class="pointer-events-none select-none absolute inset-0 flex items-center justify-center z-0">
            <img src="{{ asset('images/eftu-logo.png') }}"
                 alt="Eftu Hospital Watermark"
                 class="w-[460px] max-w-[80%] object-contain opacity-[0.07]">
        </div>

        <!-- Foreground Content -->
        <div class="relative z-10">
            <!-- Institutional Header -->
            <div class="border-b-2 border-slate-900 pb-4 flex items-start justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <img src="{{ asset('images/eftu-logo.png') }}"
                         alt="Eftu Hospital Logo"
                         class="h-14 w-auto object-contain">
                    <div>
                        <p class="text-[11px] font-bold tracking-widest uppercase text-teal-800">Human Resource & General Administration Directorate</p>
                        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-0.5">EFTU GENERAL HOSPITAL</h1>
                        <p class="text-xs text-slate-600">Dire Dawa, Ethiopia • Official Staff Separation & Clearance Form</p>
                    </div>
                </div>
                <div class="text-right text-xs shrink-0">
                    <span class="inline-block px-3 py-1 rounded border font-mono font-bold {{ $clearance->is_finalized ? 'border-emerald-700 bg-emerald-50/90 text-emerald-900' : 'border-amber-700 bg-amber-50/90 text-amber-900' }}">
                        {{ $clearance->is_finalized ? 'STATUS: FINALIZED & CLEARED' : 'STATUS: CONDITIONAL / HOLD' }}
                    </span>
                    <p class="font-mono font-bold text-slate-900 mt-1.5">Ref No: {{ $clearance->clearance_no }}</p>
                    <p class="text-slate-500">Issue Date: {{ $clearance->updated_at->format('d M Y') }}</p>
                </div>
            </div>

            <!-- Document Title -->
            <div class="text-center my-5">
                <h2 class="text-lg font-extrabold uppercase tracking-wider underline underline-offset-4">
                    EMPLOYEE EXIT CLEARANCE & HANDOVER CERTIFICATE
                </h2>
            </div>

            <!-- Section 1: Employee & Separation Particulars -->
            <div class="border border-slate-400 rounded mb-5 bg-white/70">
                <div class="bg-slate-100/90 px-3 py-1.5 border-b border-slate-400 text-xs font-bold uppercase tracking-wide">
                    Section I — Employee & Service Separation Particulars
                </div>
                <div class="grid grid-cols-2 text-xs divide-x divide-y divide-slate-300">
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Full Name</span><strong class="text-sm">{{ $clearance->employee->full_name }}</strong></div>
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Employee ID / Biometric PIN</span><strong class="font-mono">{{ $clearance->employee->emp_code }} / PIN: {{ $clearance->employee->biometric_pin }}</strong></div>
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Department / Clinical Unit</span><strong>{{ $clearance->employee->department->name ?? 'General Administration' }}</strong></div>
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Job Title & Employment Type</span><strong>{{ $clearance->employee->job_title }} ({{ $clearance->employee->employment_type }})</strong></div>
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Date of Employment (Hire Date)</span><strong>{{ $clearance->employee->hire_date?->format('d M Y') ?? 'N/A' }}</strong></div>
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Official Last Working Day</span><strong>{{ $clearance->last_working_day->format('d M Y') }}</strong></div>
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Mode of Separation</span><strong class="uppercase">{{ str_replace('_', ' ', $clearance->separation_type) }}</strong></div>
                    <div class="p-2.5"><span class="text-slate-500 block text-[10px] uppercase">Basic Monthly Salary (ETB)</span><strong class="font-mono">ETB {{ number_format($clearance->employee->base_salary, 2) }}</strong></div>
                </div>
                @if($clearance->reason_notes)
                    <div class="p-2.5 border-t border-slate-300 text-xs bg-slate-50/80">
                        <span class="font-bold text-slate-700">HR Notes:</span> {{ $clearance->reason_notes }}
                    </div>
                @endif
            </div>

            <!-- Section 2: Departmental Sign-off Matrix -->
            <div class="border border-slate-400 rounded mb-5 bg-white/70">
                <div class="bg-slate-100/90 px-3 py-1.5 border-b border-slate-400 text-xs font-bold uppercase tracking-wide">
                    Section II — Inter-Departmental Handover & Liability Clearance
                </div>
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-400 bg-slate-50/90 font-bold text-slate-700">
                            <th class="p-2.5 border-r border-slate-300 w-1/3">Department / Unit</th>
                            <th class="p-2.5 border-r border-slate-300 w-24 text-center">Status</th>
                            <th class="p-2.5 border-r border-slate-300">Remarks / Handover Verification</th>
                            <th class="p-2.5 w-36 text-center">Authorized Sign & Stamp</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-300">
                        @php
                            $rows = [
                                ['dept' => '1. Department / Unit Head',         'status' => $clearance->dept_head_status,       'remarks' => $clearance->dept_head_remarks],
                                ['dept' => '2. Central Medical Store & Supply', 'status' => $clearance->store_inventory_status, 'remarks' => $clearance->store_inventory_remarks],
                                ['dept' => '3. STORE_MANAGER & ICT Services',      'status' => $clearance->STORE_MANAGER_it_status,   'remarks' => $clearance->STORE_MANAGER_it_remarks],
                                ['dept' => '4. Finance, Cashier & Credit',      'status' => $clearance->finance_status,         'remarks' => $clearance->finance_remarks],
                                ['dept' => '5. Human Resource Management',      'status' => $clearance->hr_status,              'remarks' => $clearance->hr_remarks],
                            ];
                        @endphp
                        @foreach($rows as $r)
                            <tr>
                                <td class="p-3 border-r border-slate-300 font-bold">{{ $r['dept'] }}</td>
                                <td class="p-3 border-r border-slate-300 text-center font-mono font-bold {{ $r['status'] === 'CLEARED' ? 'text-emerald-800' : 'text-rose-700' }}">
                                    {{ $r['status'] }}
                                </td>
                                <td class="p-3 border-r border-slate-300 text-slate-700">{{ $r['remarks'] }}</td>
                                <td class="p-3 h-12 align-bottom text-center text-[10px] text-slate-400">_____________________</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Section 3: Terminal Settlement Summary -->
            @php
                $dailyRate   = $clearance->employee->base_salary / 30;
                $unpaidPay   = round($dailyRate * $clearance->unpaid_salary_days, 2);
                $leavePay    = round($dailyRate * $clearance->unused_leave_days, 2);
                $grossFinal  = round($unpaidPay + $leavePay, 2);
                $netFinal    = max(0, round($grossFinal - $clearance->deductions_etb, 2));
            @endphp
            <div class="border border-slate-400 rounded mb-5 bg-white/70">
                <div class="bg-slate-100/90 px-3 py-1.5 border-b border-slate-400 text-xs font-bold uppercase tracking-wide">
                    Section III — Terminal Settlement & Leave Encashment Computation (Pre-Tax Reference)
                </div>
                <div class="grid grid-cols-4 text-xs divide-x divide-slate-300">
                    <div class="p-2.5">
                        <span class="text-[10px] text-slate-500 block">Unpaid Salary ({{ $clearance->unpaid_salary_days }}d)</span>
                        <strong class="font-mono">ETB {{ number_format($unpaidPay, 2) }}</strong>
                    </div>
                    <div class="p-2.5">
                        <span class="text-[10px] text-slate-500 block">Unused Leave ({{ $clearance->unused_leave_days }}d)</span>
                        <strong class="font-mono">ETB {{ number_format($leavePay, 2) }}</strong>
                    </div>
                    <div class="p-2.5">
                        <span class="text-[10px] text-slate-500 block">Less: Liabilities / Deductions</span>
                        <strong class="font-mono text-rose-700">- ETB {{ number_format($clearance->deductions_etb, 2) }}</strong>
                    </div>
                    <div class="p-2.5 bg-slate-50/80">
                        <span class="text-[10px] text-slate-500 block">Estimated Gross Terminal</span>
                        <strong class="font-mono text-sm text-emerald-800">ETB {{ number_format($netFinal, 2) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 4: Final Institutional Approval & Employee Acknowledgment -->
        <div class="relative z-10 pt-4 border-t-2 border-slate-900 text-xs">
            <p class="text-[11px] text-slate-600 mb-6">
                <strong>Certification:</strong> This certifies that the above-named employee has returned all hospital property, clinical equipment, identification credentials, and financial advances entrusted during employment, and is hereby eligible for final terminal settlement and Certificate of Service issuance.
            </p>

            <div class="grid grid-cols-3 gap-6 text-center pt-4">
                <div>
                    <div class="border-b border-slate-800 h-10 mb-1"></div>
                    <p class="font-bold">Employee Signature</p>
                    <p class="text-[10px] text-slate-500">{{ $clearance->employee->full_name }}</p>
                </div>
                <div>
                    <div class="border-b border-slate-800 h-10 mb-1"></div>
                    <p class="font-bold">HR Director / Prepared By</p>
                    <p class="text-[10px] text-slate-500">{{ $clearance->issuer->name ?? 'Human Resource Directorate' }}</p>
                </div>
                <div>
                    <div class="border-b border-slate-800 h-10 mb-1"></div>
                    <p class="font-bold">Hospital General Manager / CEO</p>
                    <p class="text-[10px] text-slate-500">Official Hospital Seal & Date</p>
                </div>
            </div>
        </div>
    </div>

</body>
</html>