@forelse($appointmentsByDate as $day => $dayAppointments)
    @if($view !== 'daily')
        <div class="px-6 py-2 bg-slate-50 border-b">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">
                {{ \Carbon\Carbon::parse($day)->format('l, M j, Y') }}
                <span class="font-normal text-slate-400">({{ $dayAppointments->count() }})</span>
            </p>
        </div>
    @endif
    @foreach($dayAppointments as $apt)
        <div class="px-6 py-4 flex justify-between items-start">
            <div>
                <p class="font-medium">{{ $apt->client->name }}</p>
                <p class="text-sm text-slate-500">{{ $apt->servicesLabel() }} · {{ $apt->employee->name }}</p>
                <p class="text-xs text-slate-400 mt-1">{{ substr($apt->start_time,0,5) }} · {{ $apt->duration_minutes }} min</p>
            </div>
            <div class="text-right flex flex-col items-end gap-2">
                <a href="{{ route('appointments.edit', $apt) }}" class="text-xs text-fuchsia-600 font-medium hover:underline">Edit</a>
                <form method="POST" action="{{ route('appointments.update', $apt) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="client_id" value="{{ $apt->client_id }}">
                    <input type="hidden" name="employee_id" value="{{ $apt->employee_id }}">
                    @foreach($apt->services as $svc)
                    <input type="hidden" name="service_ids[]" value="{{ $svc->id }}">
                    @endforeach
                    @foreach($apt->products as $product)
                    <input type="hidden" name="product_ids[]" value="{{ $product->id }}">
                    @endforeach
                    <input type="hidden" name="appointment_date" value="{{ $apt->appointment_date->format('Y-m-d') }}">
                    <input type="hidden" name="start_time" value="{{ substr($apt->start_time, 0, 5) }}">
                    <select name="status" onchange="this.form.submit()" class="text-xs rounded-lg border-slate-300">
                        @foreach(['pending','confirmed','in_progress','completed','cancelled','no_show'] as $s)
                            <option value="{{ $s }}" @selected($apt->status===$s)>{{ str_replace('_',' ',ucfirst($s)) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>
    @endforeach
@empty
    <p class="px-6 py-8 text-slate-500">{{ $emptyMessage ?? 'No appointments for this period.' }}</p>
@endforelse
