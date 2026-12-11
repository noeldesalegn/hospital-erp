@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Procurement, Supply Chain & Vendor Contracts</h2>
    <p class="text-xs text-slate-500 mt-0.5">Departmental purchase requisitions, configurable multi-stage approval chain, PO issuance, and supplier registry</p>
</div>

<!-- KPI Summary Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Pending Approvals</p>
        <p class="text-xl font-bold text-amber-600 font-mono mt-1">{{ $stats['pending_count'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Approved / PO Issued</p>
        <p class="text-xl font-bold text-emerald-700 font-mono mt-1">{{ $stats['approved_count'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Committed Procurement Value</p>
        <p class="text-xl font-bold text-teal-700 font-mono mt-1">{{ number_format($stats['committed_value'], 2) }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Approved Suppliers</p>
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ $stats['active_vendors'] }}</p>
    </div>
</div>

<!-- Top Row: Submit Requisition | Configure Flexible Approval Chain | Register Supplier -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

    <!-- 1. New Purchase Requisition -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">1. Submit Purchase Requisition</h3>
        <p class="text-[11px] text-slate-500 mb-3">Routes automatically through threshold-based approval steps.</p>

        <form action="{{ route('procurement.requisitions.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Requesting Department</label>
                <select name="department_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Requested Items & Specifications</label>
                <textarea name="item_summary" rows="3" placeholder="e.g. 50 Boxes N95 Respirators, 20 Packs IV Cannula 18G, 2 Pulse Oximeters" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5"></textarea>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Estimated Total Cost</label>
                <input type="number" step="0.01" name="estimated_total" placeholder="12500.00" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
            </div>
            <button type="submit" class="w-full py-2 bg-teal-700 hover:bg-teal-800 text-white font-semibold rounded-lg shadow-sm transition">
                Submit Requisition for Approval
            </button>
        </form>
    </div>

    <!-- 2. Flexible Approval Chain Configurator -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">2. Flexible Approval Workflow</h3>
        <p class="text-[11px] text-slate-500 mb-3">Stages only trigger if requisition total meets the threshold.</p>

        <div class="space-y-1.5 mb-3 max-h-40 overflow-y-auto">
            @forelse($steps as $step)
                <div class="flex items-center justify-between p-2 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                    <div>
                        <span class="font-mono font-bold text-teal-700">Step {{ $step->step_order }}:</span>
                        <span class="font-semibold text-slate-800">{{ $step->role_name }}</span>
                        <span class="block text-[10px] text-slate-400">Triggers &ge; {{ number_format($step->min_amount_threshold, 2) }}</span>
                    </div>
                    <form action="{{ route('procurement.workflow.steps.destroy', $step->id) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-rose-500 hover:text-rose-700 text-[11px] font-bold px-1.5">&times;</button>
                    </form>
                </div>
            @empty
                <p class="text-xs text-slate-400">No approval stages defined.</p>
            @endforelse
        </div>

        <form action="{{ route('procurement.workflow.steps.store') }}" method="POST" class="space-y-2 text-xs border-t border-slate-100 pt-3">
            @csrf
            <div class="grid grid-cols-3 gap-2">
                <input type="number" name="step_order" value="{{ ($steps->max('step_order') ?? 0) + 1 }}" min="1" placeholder="Order" required class="border border-slate-300 rounded-lg px-2 py-1.5">
                <input type="number" step="0.01" name="min_amount_threshold" value="0" min="0" placeholder="Min Amt" required class="col-span-2 border border-slate-300 rounded-lg px-2 py-1.5">
            </div>
            <div class="flex gap-2">
                <input type="text" name="role_name" placeholder="Approver Role (e.g. Board Chair)" required class="flex-1 border border-slate-300 rounded-lg px-2.5 py-1.5">
                <button type="submit" class="px-3 py-1.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg">
                    + Add
                </button>
            </div>
        </form>
    </div>

    <!-- 3. Register Supplier / Framework Contract -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">3. Register Approved Supplier</h3>
        <p class="text-[11px] text-slate-500 mb-3">Onboard pre-qualified vendors and annual contracts.</p>

        <form action="{{ route('procurement.suppliers.store') }}" method="POST" class="space-y-2 text-xs">
            @csrf
            <input type="text" name="company_name" placeholder="Supplier / Company Name" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            <div class="grid grid-cols-2 gap-2">
                <select name="category" class="border border-slate-300 rounded-lg px-2 py-1.5">
                    <option value="Pharmaceuticals & Consumables">Pharmaceuticals</option>
                    <option value="STORE_MANAGER Equipment">STORE_MANAGER Tech</option>
                    <option value="Laboratory Reagents">Lab Reagents</option>
                    <option value="General & Office Supplies">General Supplies</option>
                </select>
                <input type="text" name="tin_number" placeholder="TIN Number" class="border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="contact_person" placeholder="Contact Person" required class="border border-slate-300 rounded-lg px-2.5 py-1.5">
                <input type="text" name="phone" placeholder="Phone Number" required class="border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="contract_ref" placeholder="Contract # (Opt)" class="border border-slate-300 rounded-lg px-2.5 py-1.5">
                <input type="date" name="contract_expiry" class="border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm transition">
                Save Supplier & Contract
            </button>
        </form>
    </div>
</div>

<!-- Requisitions & Multi-Stage Approval Queue -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm mb-6">
    <h3 class="text-sm font-bold text-slate-900 mb-3">Purchase Requisition Approval Queue & PO Issuance</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">Req #</th>
                    <th class="py-2">Department & Items</th>
                    <th class="py-2">Est. Total</th>
                    <th class="py-2">Approval Stage</th>
                    <th class="py-2">Status</th>
                    <th class="py-2 text-right">Workflow Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($requisitions as $req)
                    @php
                        $activeStep = $steps->firstWhere('step_order', $req->current_step_order);
                    @endphp
                    <tr>
                        <td class="py-3 font-mono font-bold text-slate-900">
                            {{ $req->req_number }}
                            @if($req->po_number)
                                <span class="block text-[10px] text-teal-700">{{ $req->po_number }}</span>
                            @endif
                        </td>
                        <td class="py-3">
                            <span class="font-semibold text-slate-900">{{ $req->department_name }}</span>
                            <span class="block text-[11px] text-slate-600">{{ $req->item_summary }}</span>
                            <span class="block text-[10px] text-slate-400">By: {{ $req->requested_by }}</span>
                        </td>
                        <td class="py-3 font-mono font-bold">{{ number_format($req->estimated_total, 2) }}</td>
                        <td class="py-3">
                            @if($req->status === 'PENDING')
                                <span class="px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold">
                                    Step {{ $req->current_step_order }}: {{ $activeStep->role_name ?? 'Approver' }}
                                </span>
                            @elseif($req->status === 'PO_ISSUED')
                                <span class="text-[11px] text-slate-600">Awarded: <strong>{{ $req->supplier_name }}</strong></span>
                            @else
                                <span class="text-slate-400 text-[11px]">Workflow Complete</span>
                            @endif
                        </td>
                        <td class="py-3">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                {{ $req->status === 'PO_ISSUED' ? 'bg-teal-100 text-teal-800' : ($req->status === 'APPROVED' ? 'bg-emerald-100 text-emerald-800' : ($req->status === 'REJECTED' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800')) }}">
                                {{ $req->status }}
                            </span>
                        </td>
                        <td class="py-3 text-right">
                            @if($req->status === 'PENDING')
                                <div class="inline-flex items-center gap-1.5">
                                    <form action="{{ route('procurement.requisitions.approve', $req->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded text-[11px] font-semibold">
                                            Approve Stage
                                        </button>
                                    </form>
                                    <form action="{{ route('procurement.requisitions.reject', $req->id) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="px-2 py-1 bg-rose-100 hover:bg-rose-200 text-rose-800 rounded text-[11px] font-semibold">
                                            Reject
                                        </button>
                                    </form>
                                </div>
                            @elseif($req->status === 'APPROVED')
                                <form action="{{ route('procurement.requisitions.po', $req->id) }}" method="POST" class="inline-flex items-center gap-1.5">
                                    @csrf
                                    <select name="supplier_id" required class="border border-slate-300 rounded px-2 py-1 text-[11px]">
                                        <option value="">Select Vendor...</option>
                                        @foreach($suppliers as $sup)
                                            <option value="{{ $sup->id }}">{{ $sup->company_name }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="px-2.5 py-1 bg-teal-700 hover:bg-teal-800 text-white rounded text-[11px] font-semibold">
                                        Issue PO
                                    </button>
                                </form>
                            @else
                                <span class="text-slate-400 text-[11px]">Closed</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-5 text-center text-slate-400">No purchase requisitions submitted yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Approved Supplier & Contract Directory -->
<div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
    <h3 class="text-sm font-bold text-slate-900 mb-3">Approved Hospital Suppliers & Framework Contracts</h3>
    <div class="overflow-x-auto">
        <table class="w-full text-xs text-left border-collapse">
            <thead>
                <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                    <th class="py-2">Code / Vendor</th>
                    <th class="py-2">Category & TIN</th>
                    <th class="py-2">Contact</th>
                    <th class="py-2 text-right">Contract Ref / Expiry</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($suppliers as $sup)
                    <tr>
                        <td class="py-2.5 font-semibold text-slate-900">
                            {{ $sup->company_name }}
                            <span class="block text-[10px] font-mono text-slate-400">{{ $sup->supplier_code }}</span>
                        </td>
                        <td class="py-2.5">
                            {{ $sup->category }}
                            <span class="block text-[10px] font-mono text-slate-400">TIN: {{ $sup->tin_number ?? 'N/A' }}</span>
                        </td>
                        <td class="py-2.5">
                            {{ $sup->contact_person }}
                            <span class="block text-[10px] text-slate-400">{{ $sup->phone }}</span>
                        </td>
                        <td class="py-2.5 text-right font-mono">
                            {{ $sup->contract_ref }}
                            <span class="block text-[10px] text-slate-400">Exp: {{ $sup->contract_expiry ?? 'Open' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-4 text-center text-slate-400">No vendors registered yet. Register your first supplier above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection