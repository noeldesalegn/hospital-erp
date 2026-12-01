<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function index()
    {
        $departments = Department::orderBy('name')->get();
        $vouchers    = DB::table('finance_vouchers')->latest('voucher_date')->limit(15)->get();
        $receipts    = DB::table('cashier_receipts')->latest('receipt_date')->limit(15)->get();
        $claims      = DB::table('medical_credit_claims')->latest('service_date')->limit(15)->get();

        $totals = [
            'total_budget'      => $departments->sum('annual_budget'),
            'total_spent'       => $departments->sum('spent_budget'),
            'cashier_revenue'   => DB::table('cashier_receipts')->sum('amount'),
            'outstanding_credit'=> DB::table('medical_credit_claims')
                ->whereIn('status', ['SUBMITTED', 'PARTIALLY_PAID'])
                ->selectRaw('SUM(claimed_amount - settled_amount) as balance')
                ->value('balance') ?? 0,
        ];

        return view('finance.index', compact('departments', 'vouchers', 'receipts', 'claims', 'totals'));
    }

    public function storeVoucher(Request $request)
    {
        $validated = $request->validate([
            'department_id' => 'required|exists:departments,id',
            'voucher_type'  => 'required|in:PAYMENT_VOUCHER,PETTY_CASH,SUPPLIER_SETTLEMENT',
            'payee_name'    => 'required|string|max:255',
            'description'   => 'required|string|max:500',
            'amount'        => 'required|numeric|min:0.01',
            'voucher_date'  => 'required|date',
        ]);

        DB::transaction(function () use ($validated) {
            DB::table('finance_vouchers')->insert([
                'voucher_number' => 'PV-' . date('Y') . '-' . rand(1000, 9999),
                'department_id'  => $validated['department_id'],
                'voucher_type'   => $validated['voucher_type'],
                'payee_name'     => $validated['payee_name'],
                'description'    => $validated['description'],
                'amount'         => $validated['amount'],
                'voucher_date'   => $validated['voucher_date'],
                'status'         => 'APPROVED',
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            // Deduct from Department Budget
            Department::where('id', $validated['department_id'])
                ->increment('spent_budget', $validated['amount']);
        });

        return back()->with('success', 'Expense voucher posted and department budget updated.');
    }

    public function storeCashierReceipt(Request $request)
    {
        $validated = $request->validate([
            'payer_name'       => 'required|string|max:255',
            'revenue_category' => 'required|in:OPD_CONSULTATION,INPATIENT_WARD,PHARMACY_SALES,LAB_DIAGNOSTICS,OTHER_REVENUE',
            'payment_method'   => 'required|in:CASH,BANK_TRANSFER,MOBILE_MONEY,POS_CARD',
            'amount'           => 'required|numeric|min:0.01',
            'receipt_date'     => 'required|date',
        ]);

        DB::table('cashier_receipts')->insert([
            'receipt_number'   => 'CR-' . date('Y') . '-' . rand(10000, 99999),
            'payer_name'       => $validated['payer_name'],
            'revenue_category' => $validated['revenue_category'],
            'payment_method'   => $validated['payment_method'],
            'amount'           => $validated['amount'],
            'receipt_date'     => $validated['receipt_date'],
            'cashier_name'     => auth()->user()->name ?? 'Cashier',
            'created_at'       => now(),
            'updated_at'       => now(),
        ]);

        return back()->with('success', 'Cashier revenue receipt recorded.');
    }

    public function storeCreditClaim(Request $request)
    {
        $validated = $request->validate([
            'sponsor_organization' => 'required|string|max:255',
            'patient_or_batch_ref' => 'required|string|max:255',
            'claimed_amount'       => 'required|numeric|min:0.01',
            'service_date'         => 'required|date',
            'due_date'             => 'required|date|after_or_equal:service_date',
        ]);

        DB::table('medical_credit_claims')->insert([
            'claim_number'         => 'CLM-' . date('Y') . '-' . rand(1000, 9999),
            'sponsor_organization' => $validated['sponsor_organization'],
            'patient_or_batch_ref' => $validated['patient_or_batch_ref'],
            'claimed_amount'       => $validated['claimed_amount'],
            'settled_amount'       => 0,
            'service_date'         => $validated['service_date'],
            'due_date'             => $validated['due_date'],
            'status'               => 'SUBMITTED',
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);

        return back()->with('success', 'Medical credit / insurance claim logged.');
    }
}