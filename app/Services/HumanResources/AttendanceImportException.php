<?php

namespace App\Services\HumanResources;

use RuntimeException;

class AttendanceImportException extends RuntimeException
{
    public static function atRow(int $row, string $reason): self
    {
        return new self(__('attendance.import.row_error', ['row' => $row, 'reason' => $reason]));
    }
}
