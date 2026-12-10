<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HrmEmployeeController;
use App\Http\Controllers\CorrespondenceController;
use App\Http\Controllers\EmployeeDocumentController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ProcurementController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\FixedAssetController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\OperationsController;


// Public ZKTeco Webhook (Exempt from CSRF)
Route::any('/iclock/cdata', [AttendanceController::class, 'handleAdmsPush'])->name('iclock.cdata');
Route::any('/iclock/getrequest', fn() => response('OK', 200)->header('Content-Type', 'text/plain'));

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected ERP System
Route::middleware(['auth'])->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // =========================================================================
    // UNIVERSAL MODULES (Accessible by ALL authenticated roles)
    // =========================================================================

    // 1. Fixed Assets & Barcodes
    Route::prefix('assets')->name('assets.')->group(function () {
        Route::get('/', [FixedAssetController::class, 'index'])->name('index');
        Route::post('/', [FixedAssetController::class, 'store'])->name('store');
    });

    // 2. Store & Inventory
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::post('/items', [InventoryController::class, 'storeItem'])->name('items.store');
        Route::post('/receipts', [InventoryController::class, 'storeReceipt'])->name('receipt.store');
        Route::post('/issues', [InventoryController::class, 'storeIssue'])->name('issue.store');
        Route::post('/inventory/checkouts', [InventoryController::class, 'storeCheckout'])->name('inventory.checkouts.store');
        Route::patch('/inventory/checkouts/{checkout}/status', [InventoryController::class, 'updateCheckoutStatus'])->name('inventory.checkouts.status');
    });
    Route::get('/reports/inventory-csv', [ReportExportController::class, 'exportInventoryCsv'])->name('reports.inventory.csv');

    // 3. Fleet, Facility & Incidents
    Route::prefix('operations')->name('operations.')->group(function () {
        Route::get('/', [OperationsController::class, 'index'])->name('index');
        Route::post('/fleet', [OperationsController::class, 'storeFleetLog'])->name('fleet.store');
        Route::post('/work-orders', [OperationsController::class, 'storeWorkOrder'])->name('workorders.store');
        Route::patch('/work-orders/{id}/resolve', [OperationsController::class, 'resolveWorkOrder'])->name('workorders.resolve');
        Route::post('/incidents', [OperationsController::class, 'storeIncident'])->name('incidents.store');
    });

    // 4. Document & Correspondence Registry (Letters & Memos)
    Route::prefix('correspondence')->name('correspondence.')->group(function () {
        Route::get('/', [CorrespondenceController::class, 'index'])->name('index');
        Route::post('/', [CorrespondenceController::class, 'store'])->name('store');
        Route::patch('/{id}/status', [CorrespondenceController::class, 'updateStatus'])->name('status');
        Route::get('/export-csv', [CorrespondenceController::class, 'exportCsv'])->name('export.csv');
    });

    // =========================================================================
    // HR EXCLUSIVE MODULES
    // =========================================================================
    Route::middleware(['role:HR'])->group(function () {
        Route::prefix('hrm')->name('hrm.')->group(function () {
            Route::get('/employees', [HrmEmployeeController::class, 'index'])->name('employees.index');
            Route::post('/employees', [HrmEmployeeController::class, 'store'])->name('employees.store');
            Route::get('/employees/{employee}/dossier', [EmployeeDocumentController::class, 'showDossier'])->name('employees.dossier');
            Route::post('/employees/{employee}/documents', [EmployeeDocumentController::class, 'storeDocument'])->name('employees.documents.store');
            Route::patch('/documents/{document}/status', [EmployeeDocumentController::class, 'updateStatus'])->name('documents.status');

            // Employee Exit Clearance & Offboarding
            Route::get('/employees/{employee}/clearance', [HrmEmployeeController::class, 'showClearanceForm'])->name('employees.clearance.form');
            Route::post('/employees/{employee}/clearance', [HrmEmployeeController::class, 'storeClearance'])->name('employees.clearance.store');
            Route::get('/clearances/{clearance}/print', [HrmEmployeeController::class, 'printClearance'])->name('clearances.print');

            // Hospital Departments Management
            Route::post('/departments', [HrmEmployeeController::class, 'storeDepartment'])->name('departments.store');
            Route::delete('/departments/{department}', [HrmEmployeeController::class, 'destroyDepartment'])->name('departments.destroy');
            });
        
        Route::prefix('attendance')->name('attendance.')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::post('/devices', [AttendanceController::class, 'storeDevice'])->name('devices.store');
            Route::put('/devices/{device}', [AttendanceController::class, 'updateDevice'])->name('devices.update');
            Route::delete('/devices/{device}', [AttendanceController::class, 'destroyDevice'])->name('devices.destroy');
            Route::post('/devices/{device}/test', [AttendanceController::class, 'testDeviceConnection'])->name('devices.test');
            Route::post('/devices/{device}/poll', [AttendanceController::class, 'pollLanDevice'])->name('devices.poll');
            Route::post('/import-dat', [AttendanceController::class, 'importUsbDat'])->name('import.dat');
            Route::post('/manual-entry', [AttendanceController::class, 'storeManualEntry'])->name('manual.store');
            Route::post('/bulk-sheet', [AttendanceController::class, 'storeBulkSheet'])->name('bulk.store');
        });
        Route::get('/reports/attendance-csv', [ReportExportController::class, 'exportAttendanceCsv'])->name('reports.attendance.csv');
    });

    // =========================================================================
    // FINANCE EXCLUSIVE MODULES
    // =========================================================================
    Route::middleware(['role:FINANCE'])->group(function () {
        Route::prefix('payroll')->name('payroll.')->group(function () {
            Route::get('/', [PayrollController::class, 'index'])->name('index');
            Route::post('/generate-run', [PayrollController::class, 'generatePayrollRun'])->name('run.generate');
            Route::get('/payslip/{employee}', [PayrollController::class, 'showPayslip'])->name('payslip');
            Route::post('/brackets', [PayrollController::class, 'storeBracket'])->name('brackets.store');
            Route::put('/brackets/{id}', [PayrollController::class, 'updateBracket'])->name('brackets.update');
            Route::delete('/brackets/{id}', [PayrollController::class, 'destroyBracket'])->name('brackets.destroy');
            Route::post('/brackets/sync-official', [PayrollController::class, 'syncOfficialBrackets'])->name('brackets.sync');
        });
        Route::get('/reports/payroll-csv', [ReportExportController::class, 'exportPayrollCsv'])->name('reports.payroll.csv');

        Route::prefix('finance')->name('finance.')->group(function () {
            Route::get('/', [FinanceController::class, 'index'])->name('index');
            Route::post('/vouchers', [FinanceController::class, 'storeVoucher'])->name('vouchers.store');
            Route::post('/cashier-receipts', [FinanceController::class, 'storeCashierReceipt'])->name('cashier.store');
            Route::post('/credit-claims', [FinanceController::class, 'storeCreditClaim'])->name('credit.store');
        });

        Route::prefix('procurement')->name('procurement.')->group(function () {
            Route::get('/', [ProcurementController::class, 'index'])->name('index');
            Route::post('/requisitions', [ProcurementController::class, 'storeRequisition'])->name('requisitions.store');
            Route::post('/requisitions/{id}/approve', [ProcurementController::class, 'approveStep'])->name('requisitions.approve');
            Route::post('/requisitions/{id}/reject', [ProcurementController::class, 'rejectRequisition'])->name('requisitions.reject');
            Route::post('/requisitions/{id}/issue-po', [ProcurementController::class, 'issuePurchaseOrder'])->name('requisitions.po');
            Route::post('/suppliers', [ProcurementController::class, 'storeSupplier'])->name('suppliers.store');
            Route::post('/workflow-steps', [ProcurementController::class, 'storeWorkflowStep'])->name('workflow.steps.store');
            Route::delete('/workflow-steps/{id}', [ProcurementController::class, 'destroyWorkflowStep'])->name('workflow.steps.destroy');
        });
    });

    // =========================================================================
    // SYSTEM ADMINISTRATION (Exclusive to ADMIN)
    // =========================================================================
    Route::middleware(['role:ADMIN'])->prefix('administration')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/role', [AdminUserController::class, 'updateRoleAndStatus'])->name('users.role');
        Route::patch('/users/{user}/password', [AdminUserController::class, 'resetPassword'])->name('users.password');
        Route::get('/workflows', [ProcurementController::class, 'workflowsIndex'])->name('workflows.index');
        Route::get('/audit-logs', [AdminUserController::class, 'auditLogs'])->name('audit.index');
    });
    
});