<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\BiometricDevice;
use App\Models\Employee;
use App\Models\Department;
use App\Services\Attendance\ZKTecoLanDriver;
use App\Services\Attendance\UsbDatAttendanceImporter;
use App\Services\Attendance\ManualAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $devices     = BiometricDevice::all();
        $employees   = Employee::with('department')->where('is_active', true)->orderBy('full_name')->get();
        $departments = Department::orderBy('name')->get();

        $logs = AttendanceLog::with(['employee.department', 'device'])
            ->when($request->filled('source'), fn($q) => $q->where('source', $request->source))
            ->latest('punch_time')
            ->paginate(25);

        return view('attendance.index', compact('devices', 'employees', 'departments', 'logs'));
    }

    public function pollLanDevice(BiometricDevice $device, ZKTecoLanDriver $driver)
    {
        $records = $driver->pullLogs($device->ip_address, $device->port);
        $inserted = 0;

        foreach ($records as $row) {
            $employee = Employee::where('biometric_pin', $row['biometric_pin'])->first();
            if (!$employee) {
                continue;
            }

            $log = AttendanceLog::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'punch_time'  => $row['punch_time'],
                ],
                [
                    'biometric_device_id' => $device->id,
                    'punch_state'         => $row['punch_state'],
                    'source'              => 'BIOMETRIC_LAN',
                    'worked_hours'        => 8.00,
                ]
            );

            if ($log->wasRecentlyCreated) {
                $inserted++;
            }
        }

        $device->update(['is_online' => true, 'last_synced_at' => now()]);

        return back()->with('success', "Polled {$device->name}: {$inserted} new biometric punches synced.");
    }

    public function handleAdmsPush(Request $request): Response
    {
        $sn    = $request->query('SN');
        $table = $request->query('table');

        $device = BiometricDevice::where('serial_number', $sn)->first();
        if ($device) {
            $device->update(['is_online' => true, 'last_synced_at' => now()]);
        }

        if ($table === 'ATTLOG') {
            $lines = preg_split('/\r\n|\r|\n/', trim($request->getContent()));
            foreach ($lines as $line) {
                $cols = explode("\t", trim($line));
                if (count($cols) >= 2) {
                    $employee = Employee::where('biometric_pin', trim($cols[0]))->first();
                    if ($employee) {
                        AttendanceLog::firstOrCreate([
                            'employee_id' => $employee->id,
                            'punch_time'  => trim($cols[1]),
                        ], [
                            'biometric_device_id' => $device?->id,
                            'punch_state'         => isset($cols[2]) ? (int)$cols[2] : 0,
                            'source'              => 'ADMS_PUSH',
                            'worked_hours'        => 8.00,
                        ]);
                    }
                }
            }
        }

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }

    public function importUsbDat(Request $request, UsbDatAttendanceImporter $importer)
    {
        $request->validate(['dat_file' => 'required|file|max:10240']);
        $count = $importer->import($request->file('dat_file'));

        return back()->with('success', "Imported {$count} attendance punches from USB .dat file.");
    }

    public function storeManualEntry(Request $request, ManualAttendanceService $manualService)
    {
        $validated = $request->validate([
            'employee_id'     => 'required|exists:employees,id',
            'attendance_date' => 'required|date',
            'check_in_time'   => 'required|date_format:H:i',
            'check_out_time'  => 'required|date_format:H:i',
            'shift_type'      => 'required|in:REGULAR_8H,ROTATING_SHIFT,NIGHT_DUTY,DUTY_24H',
            'overtime_hours'  => 'nullable|numeric|min:0|max:24',
            'manual_reason'   => 'required|in:FORGOT_PUNCH,BIOMETRIC_SENSOR_ISSUE,FIELD_DUTY_AMBULANCE,POWER_NETWORK_OUTAGE,HR_APPROVED_ADJUSTMENT',
            'manual_remarks'  => 'required|string|min:5|max:500',
        ]);

        $manualService->recordSingleManualAttendance($validated, auth()->id() ?? 1);
        
        \App\Models\ActivityAuditLog::record(
        'ATTENDANCE_OVERRIDE',
        'Single Staff Manual Attendance Override',
        "Employee ID #{$validated['employee_id']} on {$validated['attendance_date']} ({$validated['check_in_time']} - {$validated['check_out_time']}). Reason: [{$validated['manual_reason']}] {$validated['manual_remarks']}"
         );
       
         return back()->with('success', 'Manual attendance entry recorded with HR audit trail.');
    }

    public function storeBulkSheet(Request $request, ManualAttendanceService $manualService)
    {
        $validated = $request->validate([
            'attendance_date'       => 'required|date',
            'manual_reason'         => 'required|string',
            'manual_remarks'        => 'required|string|min:4',
            'rows'                  => 'required|array|min:1',
            'rows.*.selected'       => 'nullable|boolean',
            'rows.*.employee_id'    => 'required|exists:employees,id',
            'rows.*.check_in_time'  => 'required|date_format:H:i',
            'rows.*.check_out_time' => 'required|date_format:H:i',
            'rows.*.overtime_hours' => 'nullable|numeric|min:0',
        ]);

        $selectedRows = collect($validated['rows'])
            ->filter(fn($r) => !empty($r['selected']))
            ->map(fn($r) => [
                'employee_id'     => $r['employee_id'],
                'attendance_date' => $validated['attendance_date'],
                'check_in_time'   => $r['check_in_time'],
                'check_out_time'  => $r['check_out_time'],
                'shift_type'      => 'REGULAR_8H',
                'overtime_hours'  => $r['overtime_hours'] ?? 0,
                'manual_reason'   => $validated['manual_reason'],
                'manual_remarks'  => $validated['manual_remarks'],
            ])->values()->all();

        $inserted = $manualService->recordBulkDepartmentAttendance($selectedRows, auth()->id() ?? 1);
        \App\Models\ActivityAuditLog::record(
        'ATTENDANCE_OVERRIDE',
        'Bulk Department Shift Attendance Posted',
        "Recorded manual attendance for {$inserted} employees on {$validated['attendance_date']}. Reason: [{$validated['manual_reason']}] {$validated['manual_remarks']}"
        );
        return back()->with('success', "Bulk manual attendance recorded for {$inserted} employees.");
    }
}