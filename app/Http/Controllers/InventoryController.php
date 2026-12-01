<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index()
    {
        $items       = DB::table('inventory_items')->orderBy('name')->get();
        $departments = Department::orderBy('name')->get();

        $lowStockItems = DB::table('inventory_items')
            ->whereColumn('stock_qty', '<=', 'reorder_level')
            ->orderBy('stock_qty')
            ->get();

        $movements = DB::table('inventory_movements as m')
            ->join('inventory_items as i', 'm.inventory_item_id', '=', 'i.id')
            ->leftJoin('departments as d', 'm.department_id', '=', 'd.id')
            ->select(
                'm.*',
                'i.sku',
                'i.name as item_name',
                'i.unit',
                'd.name as department_name'
            )
            ->latest('m.created_at')
            ->limit(25)
            ->get();

        $stats = [
            'total_skus'      => $items->count(),
            'low_stock_count' => $lowStockItems->count(),
            'total_valuation' => $items->sum(fn($i) => $i->stock_qty * $i->unit_cost),
        ];

        return view('inventory.index', compact('items', 'departments', 'lowStockItems', 'movements', 'stats'));
    }

    /**
     * Register a new Store SKU / Item
     */
    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'sku'           => 'required|string|max:40|unique:inventory_items,sku',
            'name'          => 'required|string|max:255',
            'category'      => 'required|string|max:100',
            'unit'          => 'required|string|max:20',
            'stock_qty'     => 'required|integer|min:0',
            'reorder_level' => 'required|integer|min:1',
            'unit_cost'     => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated) {
            $itemId = DB::table('inventory_items')->insertGetId([
                'sku'           => strtoupper($validated['sku']),
                'name'          => $validated['name'],
                'category'      => $validated['category'],
                'unit'          => $validated['unit'],
                'stock_qty'     => $validated['stock_qty'],
                'reorder_level' => $validated['reorder_level'],
                'unit_cost'     => $validated['unit_cost'],
                'created_at'    => now(),
                'updated_at'    => now(),
            ]);

            if ($validated['stock_qty'] > 0) {
                DB::table('inventory_movements')->insert([
                    'reference_no'         => 'GRN-' . date('Y') . '-' . rand(1000, 9999),
                    'inventory_item_id'    => $itemId,
                    'movement_type'        => 'STOCK_RECEIPT',
                    'quantity'             => $validated['stock_qty'],
                    'supplier_or_receiver' => 'Opening Balance Stock',
                    'remarks'              => 'Initial SKU registration',
                    'recorded_by'          => auth()->user()->name ?? 'Store Keeper',
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ]);
            }
        });

        return back()->with('success', "Store item {$validated['name']} added to catalog.");
    }

    /**
     * Record Goods Received Note (GRN / Stock In)
     */
    public function storeReceipt(Request $request)
    {
        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity'          => 'required|integer|min:1',
            'supplier_name'     => 'required|string|max:255',
            'unit_cost'         => 'nullable|numeric|min:0',
            'remarks'           => 'nullable|string|max:500',
        ]);

        DB::transaction(function () use ($validated) {
            $updateData = [
                'stock_qty'  => DB::raw("stock_qty + {$validated['quantity']}"),
                'updated_at' => now(),
            ];

            if (!empty($validated['unit_cost'])) {
                $updateData['unit_cost'] = $validated['unit_cost'];
            }

            DB::table('inventory_items')
                ->where('id', $validated['inventory_item_id'])
                ->update($updateData);

            DB::table('inventory_movements')->insert([
                'reference_no'         => 'GRN-' . date('Y') . '-' . rand(1000, 9999),
                'inventory_item_id'    => $validated['inventory_item_id'],
                'movement_type'        => 'STOCK_RECEIPT',
                'quantity'             => $validated['quantity'],
                'supplier_or_receiver' => $validated['supplier_name'],
                'remarks'              => $validated['remarks'] ?? 'Supplier delivery verified',
                'recorded_by'          => auth()->user()->name ?? 'Store Keeper',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);
        });

        return back()->with('success', "Stock receipt (+{$validated['quantity']}) posted and inventory balance updated.");
    }

    /**
     * Record Store Issue Voucher (SIV / Stock Out to Hospital Ward/Dept)
     */
    public function storeIssue(Request $request)
    {
        $validated = $request->validate([
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'department_id'     => 'required|exists:departments,id',
            'quantity'          => 'required|integer|min:1',
            'receiver_name'     => 'required|string|max:255',
            'remarks'           => 'nullable|string|max:500',
        ]);

        $item = DB::table('inventory_items')->where('id', $validated['inventory_item_id'])->first();

        if ($item->stock_qty < $validated['quantity']) {
            return back()->withErrors([
                'quantity' => "Insufficient stock for {$item->name}. Available: {$item->stock_qty} {$item->unit}.",
            ]);
        }

        DB::transaction(function () use ($validated) {
            DB::table('inventory_items')
                ->where('id', $validated['inventory_item_id'])
                ->decrement('stock_qty', $validated['quantity']);

            DB::table('inventory_movements')->insert([
                'reference_no'         => 'SIV-' . date('Y') . '-' . rand(1000, 9999),
                'inventory_item_id'    => $validated['inventory_item_id'],
                'movement_type'        => 'DEPARTMENT_ISSUE',
                'quantity'             => $validated['quantity'],
                'department_id'        => $validated['department_id'],
                'supplier_or_receiver' => $validated['receiver_name'],
                'remarks'              => $validated['remarks'] ?? 'Issued against department requisition',
                'recorded_by'          => auth()->user()->name ?? 'Store Keeper',
                'created_at'           => now(),
                'updated_at'           => now(),
            ]);
        });

        return back()->with('success', "Store Issue Voucher (-{$validated['quantity']} {$item->unit}) recorded.");
    }
}