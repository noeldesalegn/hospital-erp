@extends('layouts.app')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <h2 class="text-xl font-bold text-slate-900">Fixed Assets & STORE_MANAGER Inventory</h2>
        <p class="text-xs text-slate-500 mt-0.5">Straight-Line & Declining Balance Depreciation with Code-128 Barcode generation</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    <!-- Left 2 Cols: Asset Register & Active Depreciation Table -->
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Registered Hospital Equipment & Assets</h3>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                            <th class="py-2">Asset Tag</th>
                            <th class="py-2">Item Name & Dept</th>
                            <th class="py-2">Cost</th>
                            <th class="py-2">Depr. Method</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($assets as $asset)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 font-mono font-bold text-slate-900">{{ $asset->asset_tag }}</td>
                                <td class="py-3">
                                    <span class="font-semibold text-slate-900">{{ $asset->name }}</span>
                                    <span class="block text-slate-400 text-[10px]">{{ $asset->category }} • {{ $asset->department->name ?? 'Hospital General' }}</span>
                                </td>
                                <td class="py-3 font-mono">{{ number_format($asset->purchase_cost, 2) }}</td>
                                <td class="py-3"><span class="px-2 py-0.5 bg-slate-100 rounded text-[10px] font-mono">{{ $asset->depreciation_method }}</span></td>
                                <td class="py-3"><span class="px-2 py-0.5 bg-emerald-100 text-emerald-800 rounded font-semibold text-[10px]">{{ $asset->condition_status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-center text-slate-400">No fixed assets registered.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Depreciation Schedule of Selected Asset -->
        @if($selectedAsset && !empty($schedule))
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Depreciation Forecast Schedule</h3>
                        <p class="text-[11px] text-slate-500">Asset: {{ $selectedAsset->name }} ({{ $selectedAsset->asset_tag }}) — {{ $selectedAsset->depreciation_method }}</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left border-collapse">
                        <thead>
                            <tr class="border-b border-slate-200 text-slate-400 font-semibold">
                                <th class="py-2">Life Year</th>
                                <th class="py-2">Annual Depreciation Expense</th>
                                <th class="py-2">Accumulated Depreciation</th>
                                <th class="py-2 text-right">Ending Book Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-mono">
                            @foreach($schedule as $row)
                                <tr>
                                    <td class="py-2.5 font-bold text-slate-700">Year {{ $row['year'] }}</td>
                                    <td class="py-2.5 text-rose-600">-{{ number_format($row['annual_depreciation'], 2) }}</td>
                                    <td class="py-2.5">{{ number_format($row['accumulated_depreciation'], 2) }}</td>
                                    <td class="py-2.5 text-right font-bold text-slate-900">{{ number_format($row['ending_book_value'], 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <!-- Right Col: Register New Asset & Live Barcode Tag -->
    <div class="space-y-6">
        <!-- New Asset Form -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <h3 class="text-sm font-bold text-slate-900 mb-1">Register New Fixed Asset</h3>
            <p class="text-[11px] text-slate-500 mb-4">Generates trackable inventory tag with barcode encoding.</p>

            <form action="{{ route('assets.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Asset Tag</label>
                    <input type="text" id="tag_input" name="asset_tag" placeholder="MED-EQ-0940" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500 font-mono">
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Item Name</label>
                    <input type="text" name="name" placeholder="e.g. ICU Patient Monitor" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Category</label>
                        <input type="text" name="category" placeholder="STORE_MANAGER / IT / Fleet" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Department</label>
                        <select name="department_id" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Purchase Cost</label>
                        <input type="number" step="0.01" name="purchase_cost" placeholder="45000" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Salvage Value</label>
                        <input type="number" step="0.01" name="salvage_value" value="0" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Useful Life (Yrs)</label>
                        <input type="number" name="useful_life_years" value="5" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Purchase Date</label>
                        <input type="date" name="purchase_date" value="{{ date('Y-m-d') }}" required class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Depreciation Method</label>
                    <select name="depreciation_method" class="w-full border border-slate-300 rounded-lg px-2.5 py-1.5 outline-none focus:ring-1 focus:ring-teal-500">
                        <option value="STRAIGHT_LINE">Straight-Line Depreciation</option>
                        <option value="DECLINING_BALANCE">Double Declining Balance</option>
                    </select>
                </div>

                <button type="submit" class="w-full py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold rounded-lg shadow-sm transition">
                    Save Asset Record
                </button>
            </form>
        </div>

        <!-- Printable Code-128 Barcode Tag -->
        @if($selectedAsset)
            <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm text-center">
                <h4 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Hospital Physical Asset Tag</h4>
                <div class="border-2 border-dashed border-slate-300 rounded-lg p-3 inline-block bg-slate-50">
                    <p class="text-[11px] font-bold text-slate-900">{{ $selectedAsset->name }}</p>
                    <svg id="barcode" class="mx-auto my-1"></svg>
                    <p class="text-[10px] text-slate-500 font-mono">{{ $selectedAsset->asset_tag }}</p>
                </div>
                <div class="mt-3">
                    <button onclick="window.print()" class="px-3 py-1.5 bg-teal-600 text-white text-xs font-semibold rounded-lg">
                        Print Barcode Tag
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function () {
        @if($selectedAsset)
            JsBarcode("#barcode", "{{ $selectedAsset->asset_tag }}", {
                format: "CODE128",
                width: 1.5,
                height: 42,
                displayValue: false
            });
        @endif
    });
</script>
@endpush