<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Services\Procurement\DynamicApprovalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProcurementController extends Controller
{
    public function index()
    {
        $departments = Department::orderBy('name')->get();
        $suppliers   = DB::table('suppliers')->orderBy('company_name')->get();

        // Load active Procurement approval workflow & its ordered steps
        $workflow = DB::table('approval_workflows')->where('module_key', 'PROCUREMENT_PO')->first();
        $steps    = $workflow
            ? DB::table('approval_workflow_steps')->where('approval_workflow_id', $workflow->id)->orderBy('step_order')->get()
            : collect();

        $requisitions = DB::table('purchase_requisitions as r')
            ->join('departments as d', 'r.department_id', '=', 'd.id')
            ->leftJoin('suppliers as s', 'r.awarded_supplier_id', '=', 's.id')
            ->select('r.*', 'd.name as department_name', 's.company_name as supplier_name')
            ->latest('r.created_at')
            ->get();

        $stats = [
            'pending_count'  => $requisitions->where('status', 'PENDING')->count(),
            'approved_count' => $requisitions->whereIn('status', ['APPROVED', 'PO_ISSUED'])->count(),
            'committed_value'=> $requisitions->whereIn('status', ['APPROVED', 'PO_ISSUED'])->sum('estimated_total'),
            'active_vendors' => $suppliers->where('status', 'ACTIVE')->count(),
        ];

        return view('procurement.index', compact(
            'departments',
            'suppliers',
            'workflow',
            'steps',
            'requisitions',
            'stats'
        ));
    }

    /**
     * Submit a new Departmental Purchase Requisition
     */
    public function storeRequisition(Request $request)
    {
        $validated = $request->validate([
            'department_id'   => 'required|exists:departments,id',
            'item_summary'    => 'required|string|max:500',
            'estimated_total' => 'required|numeric|min:1',
        ]);

        // Determine the starting step order from the configured workflow
        $workflow = DB::table('approval_workflows')->where('module_key', 'PROCUREMENT_PO')->first();
        $firstStep = $workflow
            ? DB::table('approval_workflow_steps')
                ->where('approval_workflow_id', $workflow->id)
                ->orderBy('step_order')
                ->first()
            : null;

        DB::table('purchase_requisitions')->insert([
            'req_number'         => 'PR-' . date('Y') . '-' . rand(1000, 9999),
            'department_id'      => $validated['department_id'],
            'requested_by'       => auth()->user()->name ?? 'Department Requester',
            'item_summary'       => $validated['item_summary'],
            'estimated_total'    => $validated['estimated_total'],
            'current_step_order' => $firstStep ? $firstStep->step_order : 1,
            'status'             => 'PENDING',
            'created_at'         => now(),
            'updated_at'         => now(),
        ]);

        return back()->with('success', 'Purchase requisition submitted into the approval workflow.');
    }

    /**
     * Approve current stage and advance to next threshold-matched stage (or finalize)
     */
    public function approveStep(int $id, DynamicApprovalService $approvalService)
    {
        $result = $approvalService->advanceRequisition($id);

        if ($result === 'APPROVED') {
            return back()->with('success', 'Final approval granted! Requisition is ready for Purchase Order (PO) issuance.');
        }

        return back()->with('success', "Stage approved. Requisition advanced ({$result}).");
    }

    /**
     * Reject a Purchase Requisition
     */
    public function rejectRequisition(int $id)
    {
        DB::table('purchase_requisitions')
            ->where('id', $id)
            ->update([
                'status'     => 'REJECTED',
                'updated_at' => now(),
            ]);

        return back()->with('success', 'Purchase requisition marked as REJECTED.');
    }

    /**
     * Award an Approved Requisition to a Vendor & Issue Official Purchase Order (PO)
     */
    public function issuePurchaseOrder(Request $request, int $id)
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
        ]);

        $poNumber = 'PO-' . date('Y') . '-' . rand(10000, 99999);

        DB::table('purchase_requisitions')
            ->where('id', $id)
            ->update([
                'status'              => 'PO_ISSUED',
                'awarded_supplier_id' => $validated['supplier_id'],
                'po_number'           => $poNumber,
                'updated_at'          => now(),
            ]);

        return back()->with('success', "Official Purchase Order {$poNumber} issued to selected supplier.");
    }

    /**
     * Register a Hospital Vendor / Framework Contract
     */
    public function storeSupplier(Request $request)
    {
        $validated = $request->validate([
            'company_name'    => 'required|string|max:255',
            'category'        => 'required|string|max:100',
            'tin_number'      => 'nullable|string|max:50',
            'contact_person'  => 'required|string|max:255',
            'phone'           => 'required|string|max:40',
            'contract_ref'    => 'nullable|string|max:100',
            'contract_expiry' => 'nullable|date',
        ]);

        DB::table('suppliers')->insert([
            'supplier_code'   => 'SUP-' . rand(1000, 9999),
            'company_name'    => $validated['company_name'],
            'category'        => $validated['category'],
            'tin_number'      => $validated['tin_number'] ?? null,
            'contact_person'  => $validated['contact_person'],
            'phone'           => $validated['phone'],
            'contract_ref'    => $validated['contract_ref'] ?? 'Spot Purchase',
            'contract_expiry' => $validated['contract_expiry'] ?? null,
            'status'          => 'ACTIVE',
            'created_at'      => now(),
            'updated_at'      => now(),
        ]);

        return back()->with('success', "Supplier {$validated['company_name']} added to approved vendor registry.");
    }

    /**
     * Add a Custom Approval Stage to the Flexible Approval Chain
     */
    public function storeWorkflowStep(Request $request)
    {
        $validated = $request->validate([
            'step_order'           => 'required|integer|min:1|max:20',
            'role_name'            => 'required|string|max:255',
            'min_amount_threshold' => 'required|numeric|min:0',
        ]);

        $workflow = DB::table('approval_workflows')->where('module_key', 'PROCUREMENT_PO')->first();
        if (!$workflow) {
            $wfId = DB::table('approval_workflows')->insertGetId([
                'module_key' => 'PROCUREMENT_PO',
                'name'       => 'Hospital Requisition to Purchase Order Chain',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $wfId = $workflow->id;
        }

        DB::table('approval_workflow_steps')->insert([
            'approval_workflow_id' => $wfId,
            'step_order'           => $validated['step_order'],
            'role_name'            => $validated['role_name'],
            'min_amount_threshold' => $validated['min_amount_threshold'],
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        return back()->with('success', "Approval stage '{$validated['role_name']}' added to workflow.");
    }

    /**
     * Remove an Approval Stage
     */
    public function destroyWorkflowStep(int $id)
    {
        DB::table('approval_workflow_steps')->where('id', $id)->delete();
        return back()->with('success', 'Approval workflow stage removed.');
    }

    public function workflowsIndex()
    {
        return redirect()->route('procurement.index');
    }
}