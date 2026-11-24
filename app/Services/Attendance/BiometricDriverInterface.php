<?php

namespace App\Services\Attendance;

interface BiometricDriverInterface
{
    /**
     * Pull raw attendance logs from a biometric device on the local network.
     *
     * @param string $ipAddress
     * @param int $port
     * @return array<int, array{biometric_pin: string, punch_time: string, punch_state: int}>
     */
    public function pullLogs(string $ipAddress, int $port = 4370): array;
}