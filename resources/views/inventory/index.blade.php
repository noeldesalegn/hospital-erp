@extends('layouts.app')

@section('content')
<div class="mb-6">
    <h2 class="text-xl font-bold text-slate-900">Central Store & Inventory Management</h2>
    <p class="text-xs text-slate-500 mt-0.5">Goods Received Notes (GRN), Department Store Issues (SIV), and automated low-stock alerts</p>
</div>
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Central Store & Inventory Management</h2>
        <p class="text-xs text-slate-500 mt-0.5">Goods Received Notes (GRN), Department Store Issues (SIV), and automated low-stock alerts</p>
    </div>
    <div class="flex items-center gap-2 no-print">
        <a href="{{ route('reports.inventory.csv') }}" class="px-3.5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold rounded-lg shadow-sm">
            ⬇ Export Stock CSV
        </a>
        <button type="button" onclick="window.print()" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold rounded-lg shadow-sm">
            🖨️ Print Stock Sheet
        </button>
    </div>
</div>

<!-- Low-Stock Alert Banner -->
@if($lowStockItems->isNotEmpty())
    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-start gap-3">
            <span class="text-xl">⚠️</span>
            <div>
                <h3 class="text-xs font-bold text-rose-900 uppercase tracking-wide">
                    Low-Stock Reorder Alert ({{ $lowStockItems->count() }} {{ Str::plural('Item', $lowStockItems->count()) }} Below Minimum)
                </h3>
                <p class="text-xs text-rose-700 mt-0.5">
                    @foreach($lowStockItems as $low)
                        <span class="font-semibold">{{ $low->name }}</span> ({{ $low->stock_qty }}/{{ $low->reorder_level }} {{ $low->unit }}){{ !$loop->last ? ' • ' : '' }}
                    @endforeach
                </p>
            </div>
        </div>
    </div>
@endif

<!-- KPI Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Cataloged Store SKUs</p>
        <p class="text-xl font-bold text-slate-900 font-mono mt-1">{{ $stats['total_skus'] }}</p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Items Needing Reorder</p>
        <p class="text-xl font-bold {{ $stats['low_stock_count'] > 0 ? 'text-rose-600' : 'text-emerald-700' }} font-mono mt-1">
            {{ $stats['low_stock_count'] }}
        </p>
    </div>
    <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm">
        <p class="text-[11px] font-semibold text-slate-400 uppercase">Total Store Valuation</p>
        <p class="text-xl font-bold text-teal-700 font-mono mt-1">{{ number_format($stats['total_valuation'], 2) }}</p>
    </div>
</div>

<!-- 3 Action Cards: Stock Receipt (GRN) | Department Issue (SIV) | Add New Store SKU -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">

    <!-- 1. Stock Receipt (GRN) -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">1. Stock Receipt (GRN — Stock In)</h3>
        <p class="text-[11px] text-slate-500 mb-3">Log incoming deliveries from suppliers into central store.</p>

        <form action="{{ route('inventory.receipt.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Select Item</label>
                <select name="inventory_item_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                    @foreach($items as $item)
                        <option value="{{ $item->id }}">{{ $item->sku }} — {{ $item->name }} (Bal: {{ $item->stock_qty }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Qty Received</label>
                    <input type="number" name="quantity" min="1" placeholder="50" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Unit Cost (Opt)</label>
                    <input type="number" step="0.01" name="unit_cost" placeholder="Keep current" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Supplier / Vendor Name</label>
                <input type="text" name="supplier_name" placeholder="e.g. EPSS / MedTech Supplies" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Delivery Note / Batch Ref</label>
                <input type="text" name="remarks" placeholder="Invoice or GRN reference..." class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold rounded-lg shadow-sm transition">
                Post Stock Receipt (+ In)
            </button>
        </form>
    </div>

    <!-- 2. Department Stock Issue (SIV) -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">2. Department Stock Issue (SIV — Out)</h3>
        <p class="text-[11px] text-slate-500 mb-3">Dispense consumables or supplies to a hospital unit.</p>

        <form action="{{ route('inventory.issue.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Select Item</label>
                <select name="inventory_item_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                    @foreach($items as $item)
                        <option value="{{ $item->id }}">{{ $item->sku }} — {{ $item->name }} (Avail: {{ $item->stock_qty }} {{ $item->unit }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Receiving Dept</label>
                    <select name="department_id" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Qty Issued</label>
                    <input type="number" name="quantity" min="1" placeholder="10" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Received By (Staff Name)</label>
                <input type="text" name="receiver_name" placeholder="e.g. Sr. Tigist Alemu (ICU)" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Requisition Note</label>
                <input type="text" name="remarks" placeholder="Ward requisition #..." class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <button type="submit" class="w-full py-2 bg-amber-600 hover:bg-amber-700 text-white font-semibold rounded-lg shadow-sm transition">
                Issue Stock to Department (- Out)
            </button>
        </form>
    </div>

    <!-- 3. Register New Store Item -->
    <div class="bg-white p-5 rounded-xl border border-slate-200 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-1">3. Register New Store SKU</h3>
        <p class="text-[11px] text-slate-500 mb-3">Create a tracked item with minimum reorder threshold.</p>

        <form action="{{ route('inventory.items.store') }}" method="POST" class="space-y-2.5 text-xs">
            @csrf
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">SKU Code</label>
                    <input type="text" name="sku" placeholder="MED-GLV-01" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Unit</label>
                    <input type="text" name="unit" placeholder="Box / Pack / Pcs" value="Box" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Item Description</label>
                <input type="text" name="name" placeholder="e.g. Sterile Latex Surgical Gloves (Size 7.5)" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Category</label>
                <select name="category" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5">
                    <option value="Medical Consumables">Medical Consumables</option>
                    <option value="Laboratory Reagents">Laboratory Reagents</option>
                    <option value="Cleaning & Sanitation">Cleaning & Sanitation</option>
                    <option value="Stationery & Office">Stationery & Office</option>
                    <option value="IT & Spare Parts">IT & Spare Parts</option>
                </select>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Initial Qty</label>
                    <input type="number" name="stock_qty" value="25" min="0" required class="w-full border border-slate-300 rounded-lg px-2 py-1.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Reorder Min</label>
                    <input type="number" name="reorder_level" value="10" min="1" required class="w-full border border-slate-300 rounded-lg px-2 py-1.5">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Unit Cost</label>
                    <input type="number" step="0.01" name="unit_cost" value="350" min="0" required class="w-full border border-slate-300 rounded-lg px-2 py-1.5">
                </div>
            </div>
            <button type="submit" class="w-full py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm transition">
                Save New Store SKU
            </button>
        </form>
    </div>
</div>

<!-- Stock Balance & Movement Ledger -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Left: Current Store Stock Balances -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Current Store Stock Balances</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2">SKU / Item</th>
                        <th class="py-2">On Hand</th>
                        <th class="py-2">Min Level</th>
                        <th class="py-2 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($items as $item)
                        @php $isLow = $item->stock_qty <= $item->reorder_level; @endphp
                        <tr class="{{ $isLow ? 'bg-rose-50/50' : '' }}">
                            <td class="py-2.5">
                                <span class="font-semibold text-slate-900">{{ $item->name }}</span>
                                <span class="block text-[10px] font-mono text-slate-400">{{ $item->sku }} • {{ $item->category }}</span>
                            </td>
                            <td class="py-2.5 font-mono font-bold {{ $isLow ? 'text-rose-600' : 'text-slate-900' }}">
                                {{ $item->stock_qty }} {{ $item->unit }}
                            </td>
                            <td class="py-2.5 font-mono text-slate-500">{{ $item->reorder_level }}</td>
                            <td class="py-2.5 text-right">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                                    {{ $isLow ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $isLow ? 'LOW STOCK' : 'IN STOCK' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-center text-slate-400">No items in store yet. Register your first SKU above.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Right: Recent Stock Receipts & Issues Ledger -->
    <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
        <h3 class="text-sm font-bold text-slate-900 mb-3">Stock Movement Ledger (GRN & SIV)</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                        <th class="py-2">Ref #</th>
                        <th class="py-2">Item & Party</th>
                        <th class="py-2 text-right">Qty Change</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($movements as $mov)
                        <tr>
                            <td class="py-2.5 font-mono font-bold text-slate-800">
                                {{ $mov->reference_no }}
                                <span class="block text-[10px] font-normal text-slate-400">{{ \Carbon\Carbon::parse($mov->created_at)->format('Y-m-d H:i') }}</span>
                            </td>
                            <td class="py-2.5">
                                <span class="font-semibold text-slate-900">{{ $mov->item_name }}</span>
                                <span class="block text-[10px] text-slate-500">
                                    {{ $mov->movement_type === 'STOCK_RECEIPT' ? 'From: ' : 'To ' . ($mov->department_name ?? 'Dept') . ' • ' }}
                                    {{ $mov->supplier_or_receiver }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right font-mono font-bold
                                {{ $mov->movement_type === 'STOCK_RECEIPT' ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ $mov->movement_type === 'STOCK_RECEIPT' ? '+' : '-' }}{{ $mov->quantity }} {{ $mov->unit }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-slate-400">No stock receipts or issues recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection