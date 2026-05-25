<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use App\Services\AppointmentConflictService;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function __construct(
        protected AppointmentConflictService $conflicts,
        protected InvoiceService $invoices
    ) {}

    public function index(Request $request)
    {
        $period = $this->resolvePeriod($request);
        $appointments = $this->appointmentsForPeriod($period);
        $appointmentsByDate = $appointments->groupBy(fn ($a) => $a->appointment_date->format('Y-m-d'));

        $clients = Client::orderBy('name')->get();
        $services = Service::with('category')->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->where('status', 'active')->orderBy('name')->get();
        $employees = User::role('employee')->where('is_active', true)->orderBy('name')->get();

        return view('appointments.index', array_merge(
            compact('clients', 'services', 'products', 'employees', 'appointmentsByDate'),
            $period,
            ['bookingDate' => $period['view'] === 'daily' ? $period['date'] : now()->toDateString()]
        ));
    }

    public function calendar(Request $request)
    {
        $period = $this->resolvePeriod($request);
        $appointments = $this->appointmentsForPeriod($period);
        $appointmentsByDate = $appointments->groupBy(fn ($a) => $a->appointment_date->format('Y-m-d'));

        return view('appointments.calendar', array_merge($period, compact('appointmentsByDate')));
    }

    /**
     * @return array{view: string, date: string, start: string, end: string, periodLabel: string}
     */
    protected function resolvePeriod(Request $request): array
    {
        $view = in_array($request->get('view'), ['daily', 'weekly', 'monthly'], true)
            ? $request->get('view')
            : 'daily';

        $anchor = $this->resolveAnchorDate($request, $view);

        if ($view === 'weekly') {
            $start = $anchor->copy()->startOfWeek();
            $end = $anchor->copy()->endOfWeek();

            return [
                'view' => 'weekly',
                'date' => $anchor->toDateString(),
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'periodLabel' => $start->format('M j').' – '.$end->format('M j, Y'),
                'periodIsToday' => $start->lte(now()) && $end->gte(now()),
            ];
        }

        if ($view === 'monthly') {
            $start = $anchor->copy()->startOfMonth();
            $end = $anchor->copy()->endOfMonth();

            return [
                'view' => 'monthly',
                'date' => $start->toDateString(),
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
                'periodLabel' => $start->format('F Y'),
                'periodIsToday' => $start->isSameMonth(now()),
            ];
        }

        return [
            'view' => 'daily',
            'date' => $anchor->toDateString(),
            'start' => $anchor->toDateString(),
            'end' => $anchor->toDateString(),
            'periodLabel' => $anchor->isToday()
                ? 'Today\'s appointments'
                : $anchor->format('l, M j, Y'),
            'periodIsToday' => $anchor->isToday(),
        ];
    }

    protected function resolveAnchorDate(Request $request, string $view): Carbon
    {
        $today = now()->startOfDay();

        if ($request->missing('date')) {
            return $today->copy();
        }

        $rawDate = $request->get('date');

        if ($view === 'monthly' && preg_match('/^\d{4}-\d{2}$/', (string) $rawDate)) {
            return Carbon::createFromFormat('Y-m', $rawDate)->startOfMonth();
        }

        $parsed = Carbon::parse($rawDate)->startOfDay();

        if ($view === 'daily' && ! $request->boolean('picked')) {
            return $today->copy();
        }

        if ($view === 'weekly' && ! $request->boolean('picked')) {
            return $today->copy();
        }

        if ($view === 'monthly' && ! $request->boolean('picked')) {
            return $today->copy()->startOfMonth();
        }

        return $parsed;
    }

    protected function appointmentsForPeriod(array $period)
    {
        return Appointment::with(['client', 'employee', 'services', 'products'])
            ->whereBetween('appointment_date', [$period['start'], $period['end']])
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'employee_id' => 'required|exists:users,id',
            'service_ids' => 'nullable|array',
            'service_ids.*' => 'exists:services,id',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
            'appointment_date' => 'required|date',
            'start_time' => 'required',
            'status' => 'nullable|in:pending,confirmed,in_progress,completed,cancelled,no_show',
            'notes' => 'nullable|string',
        ]);

        $serviceIds = array_values(array_unique($data['service_ids'] ?? []));
        $productIds = array_values(array_unique($data['product_ids'] ?? []));

        if ($serviceIds === [] && $productIds === []) {
            return redirect()
                ->route('appointments.index', $this->indexQuery($request, $data['appointment_date']))
                ->withInput()
                ->with('error', 'Select at least one service or product.');
        }

        $durationMinutes = (int) Service::whereIn('id', $serviceIds)->sum('duration_minutes');
        if ($durationMinutes < 1 && $productIds !== []) {
            $durationMinutes = 15;
        }

        $data['duration_minutes'] = $durationMinutes;
        $data['status'] = $data['status'] ?? 'pending';

        $conflictMessage = $this->conflicts->conflictMessage(
            $data['employee_id'],
            $data['appointment_date'],
            $data['start_time'],
            $data['duration_minutes']
        );

        if ($conflictMessage) {
            return redirect()
                ->route('appointments.index', $this->indexQuery($request, $data['appointment_date']))
                ->withInput()
                ->with('error', $conflictMessage);
        }

        $appointment = Appointment::create(Arr::except($data, ['service_ids', 'product_ids']));
        $appointment->services()->attach($serviceIds);
        foreach ($productIds as $productId) {
            $appointment->products()->attach($productId, ['quantity' => 1]);
        }

        return redirect()
            ->route('appointments.index', $this->indexQuery($request, $data['appointment_date']))
            ->with('success', 'Appointment booked.');
    }

    public function edit(Appointment $appointment)
    {
        $appointment->load(['client', 'employee', 'services', 'products']);

        $clients = Client::orderBy('name')->get();
        $services = Service::with('category')->where('is_active', true)->orderBy('name')->get();
        $products = Product::query()->where('status', 'active')->orderBy('name')->get();
        $employees = User::role('employee')->where('is_active', true)->orderBy('name')->get();

        return view('appointments.edit', compact('appointment', 'clients', 'services', 'products', 'employees'));
    }

    public function update(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'employee_id' => 'required|exists:users,id',
            'service_ids' => 'nullable|array',
            'service_ids.*' => 'exists:services,id',
            'product_ids' => 'nullable|array',
            'product_ids.*' => 'exists:products,id',
            'appointment_date' => 'required|date',
            'start_time' => 'required',
            'status' => 'required|in:pending,confirmed,in_progress,completed,cancelled,no_show',
            'notes' => 'nullable|string',
        ]);

        $serviceIds = array_values(array_unique($data['service_ids'] ?? []));
        $productIds = array_values(array_unique($data['product_ids'] ?? []));

        if ($serviceIds === [] && $productIds === []) {
            return back()->withInput()->with('error', 'Select at least one service or product.');
        }

        $durationMinutes = (int) Service::whereIn('id', $serviceIds)->sum('duration_minutes');
        if ($durationMinutes < 1 && $productIds !== []) {
            $durationMinutes = 15;
        }
        $data['duration_minutes'] = $durationMinutes;

        $conflictMessage = $this->conflicts->conflictMessage(
            $data['employee_id'],
            $data['appointment_date'],
            $data['start_time'],
            $data['duration_minutes'],
            $appointment->id
        );

        if ($conflictMessage) {
            return back()->withInput()->with('error', $conflictMessage);
        }

        $appointment->update(Arr::except($data, ['service_ids', 'product_ids']));
        $appointment->services()->sync($serviceIds);
        $appointment->products()->sync(array_fill_keys($productIds, ['quantity' => 1]));

        if ($data['status'] === 'completed' && ! $appointment->fresh()->invoice) {
            $this->invoices->createFromAppointment($appointment->fresh(['services', 'products', 'client']));
        }

        return back()->with('success', 'Appointment updated.');
    }

    public function destroy(Appointment $appointment)
    {
        $date = $appointment->appointment_date->format('Y-m-d');
        $appointment->update(['status' => 'cancelled']);

        return redirect()
            ->route('appointments.index', ['date' => $date, 'view' => 'daily'])
            ->with('success', 'Appointment cancelled.');
    }

    /**
     * @return array{date: string, view?: string}
     */
    protected function indexQuery(Request $request, string $appointmentDate): array
    {
        $view = $request->get('view', 'daily');

        return match ($view) {
            'weekly' => ['view' => 'weekly', 'date' => $appointmentDate, 'picked' => 1],
            'monthly' => ['view' => 'monthly', 'date' => Carbon::parse($appointmentDate)->format('Y-m'), 'picked' => 1],
            default => ['view' => 'daily', 'date' => $appointmentDate, 'picked' => 1],
        };
    }
}
