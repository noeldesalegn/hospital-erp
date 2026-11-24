<?php

namespace App\Services\Attendance;

use App\Models\AttendanceLog;
use App\Models\Employee;
use Illuminate\Http\UploadedFile;

class UsbDatAttendanceImporter
{
    public function import(UploadedFile $file): int
    {
        $contents = file_get_contents($file->getRealPath());
        $lines = preg_split('/\r\n|\r|\n/', trim($contents));
        $inserted = 0;

        foreach ($lines as $line) {
            if (empty(trim($line))) {
                continue;
            }

            // Standard ZKTeco .dat format is tab-separated: PIN \t YYYY-MM-DD HH:MM:SS \t DeviceID \t State
            $cols = preg_split('/\t+|\s{2,}/', trim($line));
            if (count($cols) < 2) {
                continue;
            }

            $pin       = trim($cols[0]);
            $punchTime = trim($cols[1]);
            $state     = isset($cols[3]) ? (int) $cols[3] : 0;

            $employee = Employee::where('biometric_pin', $pin)->first();
            if (!$employee) {
                continue;
            }

            $log = AttendanceLog::firstOrCreate(
                [
                    'employee_id' => $employee->id,
                    'punch_time'  => $punchTime,
                ],
                [
                    'punch_state'  => $state,
                    'source'       => 'USB_DAT',
                    'worked_hours' => 8.00,
                ]
            );

            if ($log->wasRecentlyCreated) {
                $inserted++;
            }
        }

        return $inserted;
    }
}