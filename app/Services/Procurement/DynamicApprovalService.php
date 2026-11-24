<?php

namespace App\Services\Procurement;

use Illuminate\Support\Facades\DB;

class DynamicApprovalService
{
    public function advanceRequisition(int $requisitionId): string
    {
        $req = DB::table('purchase_requisitions')->where('id', $requisitionId)->first();
        if (!$req) {
            return 'NOT_FOUND';
        }

        $workflow = DB::table('approval_workflows')->where('module_key', 'PROCUREMENT_PO')->first();
        if (!$workflow) {
            DB::table('purchase_requisitions')->where('id', $requisitionId)->update(['status' => 'APPROVED']);
            return 'APPROVED';
        }

        $nextStep = DB::table('approval_workflow_steps')
            ->where('approval_workflow_id', $workflow->id)
            ->where('step_order', '>', $req->current_step_order)
            ->where('min_amount_threshold', '<=', $req->estimated_total)
            ->orderBy('step_order')
            ->first();

        if ($nextStep) {
            DB::table('purchase_requisitions')
                ->where('id', $requisitionId)
                ->update(['current_step_order' => $nextStep->step_order]);
            return 'ADVANCED_TO_STEP_' . $nextStep->step_order;
        }

        DB::table('purchase_requisitions')
            ->where('id', $requisitionId)
            ->update(['status' => 'APPROVED']);

        return 'APPROVED';
    }
}