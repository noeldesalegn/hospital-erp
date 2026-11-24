<?php

namespace App\Services\Attendance;

use App\Models\AttendanceLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ManualAttendanceService
{
    public function recordSingleManualAttendance(array $data, int $hrUserId): AttendanceLog
    {
        $checkIn  = Carbon::parse("{$data['attendance_date']} {$data['check_in_time']}");
        $checkOut = Carbon::parse("{$data['attendance_date']} {$data['check_out_time']}");

        if ($checkOut->lessThanOrEqualTo($checkIn)) {
            $checkOut->addDay(); // Handles overnight / 24h duty shifts
        }

        $workedHours = round($checkIn->diffInMinutes($checkOut) / 60, 2);

        return AttendanceLog::updateOrCreate(
            [
                'employee_id' => $data['employee_id'],
                'punch_time'  => $checkIn->format('Y-m-d H:i:s'),
            ],
            [
                'check_out_time'     => $checkOut->format('Y-m-d H:i:s'),
                'punch_state'        => 0,
                'source'             => 'HR_MANUAL_ENTRY',
                'shift_type'         => $data['shift_type'] ?? 'REGULAR_8H',
                'worked_hours'       => $workedHours,
                'overtime_hours'     => $data['overtime_hours'] ?? 0,
                'is_manual_override' => true,
                'manual_reason'      => $data['manual_reason'],
                'manual_remarks'     => $data['manual_remarks'],
                'entered_by'         => $hrUserId,
            ]
        );
    }

    public function recordBulkDepartmentAttendance(array $rows, int $hrUserId): int
    {
        $count = 0;

        DB::transaction(function () use ($rows, $hrUserId, &$count) {
            foreach ($rows as $row) {
                $this->recordSingleManualAttendance($row, $hrUserId);
                $count++;
            }
        });

        return $count;
    }
}