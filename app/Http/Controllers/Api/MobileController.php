<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Http\Request;

class MobileController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();
        $today = now()->toDateString();

        $appointmentsQuery = Appointment::with(['client:id,name,phone', 'services:id,name'])
            ->whereDate('appointment_date', $today)
            ->whereNotIn('status', ['cancelled']);

        if ($user->hasRole('employee')) {
            $appointmentsQuery->where('employee_id', $user->id);
        }

        return response()->json([
            'today_appointments' => $appointmentsQuery->orderBy('start_time')->get(),
            'revenue_today' => $user->can('view reports')
                ? Payment::whereDate('paid_at', $today)->sum('amount')
                : null,
        ]);
    }

    public function appointments(Request $request)
    {
        $user = $request->user();

        $query = Appointment::with(['client:id,name,phone', 'services:id,name,duration_minutes,price'])
            ->when($request->date, fn ($q, $d) => $q->whereDate('appointment_date', $d))
            ->when(! $request->date, fn ($q) => $q->whereDate('appointment_date', '>=', now()->toDateString()))
            ->orderBy('appointment_date')
            ->orderBy('start_time');

        if ($user->hasRole('employee')) {
            $query->where('employee_id', $user->id);
        }

        return response()->json($query->limit(50)->get());
    }

    public function appointmentShow(Appointment $appointment, Request $request)
    {
        if ($request->user()->hasRole('employee') && $appointment->employee_id !== $request->user()->id) {
            abort(403);
        }

        $appointment->load(['client', 'services', 'employee:id,name']);

        return response()->json($appointment);
    }
}
