<?php

namespace App\Http\Controllers;

use App\Models\FixedAsset;
use App\Models\Department;
use App\Services\Assets\AssetDepreciationService;
use Illuminate\Http\Request;

class FixedAssetController extends Controller
{
    public function index(AssetDepreciationService $depreciationService)
    {
        $assets      = FixedAsset::with('department')->latest()->get();
        $departments = Department::orderBy('name')->get();

        $selectedAsset = $assets->first();
        $schedule = [];
        if ($selectedAsset) {
            $schedule = $selectedAsset->depreciation_method === 'DECLINING_BALANCE'
                ? $depreciationService->decliningBalanceSchedule((float)$selectedAsset->purchase_cost, (float)$selectedAsset->salvage_value, (int)$selectedAsset->useful_life_years)
                : $depreciationService->straightLineSchedule((float)$selectedAsset->purchase_cost, (float)$selectedAsset->salvage_value, (int)$selectedAsset->useful_life_years);
        }

        return view('assets.index', compact('assets', 'departments', 'selectedAsset', 'schedule'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_tag'           => 'required|string|max:40|unique:fixed_assets,asset_tag',
            'name'                => 'required|string|max:255',
            'category'            => 'required|string|max:100',
            'department_id'       => 'required|exists:departments,id',
            'purchase_date'       => 'required|date',
            'purchase_cost'       => 'required|numeric|min:0',
            'salvage_value'       => 'required|numeric|min:0',
            'useful_life_years'   => 'required|integer|min:1|max:50',
            'depreciation_method' => 'required|in:STRAIGHT_LINE,DECLINING_BALANCE',
        ]);

        $validated['barcode_value'] = $validated['asset_tag'];
        FixedAsset::create($validated);

        return back()->with('success', "Fixed asset {$validated['asset_tag']} registered.");
    }
}