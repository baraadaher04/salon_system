<?php

namespace App\Services;

use App\Models\Appointment;
use Carbon\Carbon;

class AppointmentConflictService
{
    public function hasConflict(
        int $employeeId,
        string $date,
        string $startTime,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): bool {
        $normalizedTime = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $start = Carbon::parse("{$date} {$normalizedTime}");
        $end = $start->copy()->addMinutes($durationMinutes);

        $query = Appointment::query()
            ->where('employee_id', $employeeId)
            ->whereDate('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show']);

        if ($excludeAppointmentId) {
            $query->where('id', '!=', $excludeAppointmentId);
        }

        return $query->get()->contains(function (Appointment $appointment) use ($start, $end) {
            $time = substr((string) $appointment->start_time, 0, 8);
            $existingStart = Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$time);
            $existingEnd = $existingStart->copy()->addMinutes($appointment->duration_minutes);

            return $start->lt($existingEnd) && $end->gt($existingStart);
        });
    }

    public function conflictMessage(
        int $employeeId,
        string $date,
        string $startTime,
        int $durationMinutes,
        ?int $excludeAppointmentId = null
    ): ?string {
        $normalizedTime = strlen($startTime) === 5 ? $startTime.':00' : $startTime;
        $start = Carbon::parse("{$date} {$normalizedTime}");
        $end = $start->copy()->addMinutes($durationMinutes);

        $query = Appointment::query()
            ->with('client')
            ->where('employee_id', $employeeId)
            ->whereDate('appointment_date', $date)
            ->whereNotIn('status', ['cancelled', 'no_show']);

        if ($excludeAppointmentId) {
            $query->where('id', '!=', $excludeAppointmentId);
        }

        $conflict = $query->get()->first(function (Appointment $appointment) use ($start, $end) {
            $time = substr((string) $appointment->start_time, 0, 8);
            $existingStart = Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$time);
            $existingEnd = $existingStart->copy()->addMinutes($appointment->duration_minutes);

            return $start->lt($existingEnd) && $end->gt($existingStart);
        });

        if (! $conflict) {
            return null;
        }

        $from = substr((string) $conflict->start_time, 0, 5);
        $until = Carbon::parse($conflict->appointment_date->format('Y-m-d').' '.$from)
            ->addMinutes($conflict->duration_minutes)
            ->format('H:i');

        return "This employee is busy {$from}–{$until} ({$conflict->client->name}). Choose another time or employee.";
    }
}
