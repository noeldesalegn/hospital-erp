@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Finance, Budget, Cashier & Medical Credit</h2>
    <p class="text-xs text-slate-500 mt-0.5">Departmental budget utilization, expense vouchers, cashier collections, and corporate/insurance credit claims</p>
</div>

<!-- KPI Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Annual Hospital Budget</p>
        <p class="text-lg font-bold text-slate-900 font-mono mt-1">{{ number_format($totals['total_budget'], 2) }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Budget Utilized</p>
        <p class="text-lg font-bold text-amber-600 font-mono mt-1">{{ number_format($totals['total_spent'], 2) }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Cashier Revenue Collected</p>
        <p class="text-lg font-bold text-emerald-700 font-mono mt-1">{{ number_format($totals['cashier_revenue'], 2) }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Outstanding Medical Credit</p>
        <p class="text-lg font-bold text-teal-700 font-mono mt-1">{{ number_format($totals['outstanding_credit'], 2) }}</p>
    </div>
</div>

<!-- 3 Action Forms: Expense Voucher | Cashier Receipt | Medical Credit Claim -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- 1. Post Expense Voucher -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">1. Issue Expense / Payment Voucher</h3>
        <form action="{{ route('finance.vouchers.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <select name="department_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }} (Rem: {{ number_format($dept->annual_budget - $dept->spent_budget, 0) }})</option>
                @endforeach
            </select>
            <select name="voucher_type" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                <option value="PAYMENT_VOUCHER">Payment Voucher</option>
                <option value="PETTY_CASH">Petty Cash Disbursement</option>
                <option value="SUPPLIER_SETTLEMENT">Supplier Invoice Settlement</option>
            </select>
            <input type="text" name="payee_name" placeholder="Payee / Vendor Name" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            <input type="text" name="description" placeholder="Expense purpose..." required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.01" name="amount" placeholder="Amount" required class="border border-slate-300 rounded-lg px-2.5 py-1.5">
                <input type="date" name="voucher_date" value="{{ date('Y-m-d') }}" required class="border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg">Post Voucher</button>
        </form>
    </div>

    <!-- 2. Cashier Revenue Collection -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">2. Cashier Revenue Receipt</h3>
        <form action="{{ route('finance.cashier.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <input type="text" name="payer_name" placeholder="Patient / Payer Full Name" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            <select name="revenue_category" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                <option value="OPD_CONSULTATION">OPD Consultation & Card</option>
                <option value="INPATIENT_WARD">Inpatient / Ward Bed Fee</option>
                <option value="PHARMACY_SALES">Pharmacy Cash Sales</option>
                <option value="LAB_DIAGNOSTICS">Laboratory & Imaging</option>
                <option value="OTHER_REVENUE">Other Hospital Revenue</option>
            </select>
            <select name="payment_method" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                <option value="CASH">Cash at Desk</option>
                <option value="BANK_TRANSFER">Direct Bank Transfer</option>
                <option value="MOBILE_MONEY">Mobile Money / Telebirr</option>
                <option value="POS_CARD">POS Card Terminal</option>
            </select>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="0.01" name="amount" placeholder="Amount Collected" required class="border border-slate-300 rounded-lg px-2.5 py-1.5">
                <input type="date" name="receipt_date" value="{{ date('Y-m-d') }}" required class="border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold rounded-lg">Issue Cashier Receipt</button>
        </form>
    </div>

    <!-- 3. Medical Credit & Insurance Claim -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">3. Medical Credit & Insurance Claim</h3>
        <form action="{{ route('finance.credit.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <input type="text" name="sponsor_organization" placeholder="Insurance / Corporate Sponsor Name" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            <input type="text" name="patient_or_batch_ref" placeholder="Patient ID or Claim Batch Ref" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            <input type="number" step="0.01" name="claimed_amount" placeholder="Credit Amount Billed" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="text-[10px] text-slate-400">Service Date</label>
                    <input type="date" name="service_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-lg px-2 py-1">
                </div>
                <div>
                    <label class="text-[10px] text-slate-400">Payment Due Date</label>
                    <input type="date" name="due_date" value="{{ date('Y-m-d', strtotime('+30 days')) }}" required class="w-full border border-slate-300 rounded-lg px-2 py-1">
                </div>
            </div>
            <button type="submit" class="w-full py-2 bg-teal-700 hover:bg-teal-800 text-white font-semibold rounded-lg">Log Credit Claim</button>
        </form>
    </div>
</div>

<!-- Departmental Budget Utilization Table -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm mb-6">
    <h3 class="text-sm font-bold text-slate-900 mb-3">Departmental Budget Control</h3>
    <table class="w-full text-xs text-left border-collapse">
        <thead>
            <tr class="border-b border-slate-200 text-slate-400">
                <th class="py-2">Department</th>
                <th class="py-2">Annual Allocation</th>
                <th class="py-2">Spent to Date</th>
                <th class="py-2 text-right">Remaining Balance</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 font-mono">
            @foreach($departments as $dept)
                <tr>
                    <td class="py-2.5 font-sans font-semibold text-slate-900">{{ $dept->name }}</td>
                    <td class="py-2.5">{{ number_format($dept->annual_budget, 2) }}</td>
                    <td class="py-2.5 text-amber-700">{{ number_format($dept->spent_budget, 2) }}</td>
                    <td class="py-2.5 text-right font-bold text-emerald-700">{{ number_format($dept->annual_budget - $dept->spent_budget, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<!-- Ledgers: Cashier Receipts & Medical Credit Claims -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Recent Cashier Receipts</h3>
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400">
                    <th class="py-2">Receipt #</th>
                    <th class="py-2">Payer & Category</th>
                    <th class="py-2 text-right">Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($receipts as $r)
                    <tr>
                        <td class="py-2 font-mono font-bold">{{ $r->receipt_number }}</td>
                        <td class="py-2">{{ $r->payer_name }} <span class="block text-[10px] text-slate-400">{{ $r->revenue_category }} • {{ $r->payment_method }}</span></td>
                        <td class="py-2 text-right font-mono font-bold text-emerald-700">{{ number_format($r->amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="py-4 text-center text-slate-400">No cashier receipts recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Medical Credit & Corporate Insurance Claims</h3>
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400">
                    <th class="py-2">Claim #</th>
                    <th class="py-2">Sponsor Organization</th>
                    <th class="py-2">Due Date</th>
                    <th class="py-2 text-right">Billed Amount</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($claims as $c)
                    <tr>
                        <td class="py-2 font-mono font-bold">{{ $c->claim_number }}</td>
                        <td class="py-2">{{ $c->sponsor_organization }} <span class="block text-[10px] text-slate-400">Ref: {{ $c->patient_or_batch_ref }}</span></td>
                        <td class="py-2 font-mono">{{ $c->due_date }}</td>
                        <td class="py-2 text-right font-mono font-bold text-teal-700">{{ number_format($c->claimed_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-center text-slate-400">No credit claims logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection