@php
    $selectedServices = old('service_ids', $appointment->services->pluck('id')->all());
    $selectedProducts = old('product_ids', $appointment->products->pluck('id')->all());
    $startTime = old('start_time', substr((string) $appointment->start_time, 0, 5));
@endphp
<div>
    <label class="block font-medium mb-1">Client</label>
    <select name="client_id" required class="w-full rounded-lg border-slate-300">
        @foreach($clients as $c)
            <option value="{{ $c->id }}" @selected(old('client_id', $appointment->client_id) == $c->id)>{{ $c->name }} ({{ $c->phone }})</option>
        @endforeach
    </select>
</div>
<div>
    <label class="block font-medium mb-1">Services</label>
    <p class="text-xs text-slate-500 mb-2">Select one or more.</p>
    <div class="max-h-44 overflow-y-auto space-y-2 rounded-lg border border-slate-200 p-3">
        @foreach($services as $s)
            <label class="flex items-start gap-2 cursor-pointer text-slate-700">
                <input type="checkbox" name="service_ids[]" value="{{ $s->id }}"
                       class="mt-0.5 rounded border-slate-300 text-fuchsia-600"
                       @checked(in_array($s->id, array_map('intval', (array) $selectedServices)))>
                <span class="text-sm">{{ $s->name }} — ${{ $s->price }} <span class="text-slate-400">({{ $s->duration_minutes }} min)</span></span>
            </label>
        @endforeach
    </div>
</div>
@if(isset($products) && $products->isNotEmpty())
<div>
    <label class="block font-medium mb-1">Products (inventory)</label>
    <p class="text-xs text-slate-500 mb-2">From Inventory — new products appear here automatically.</p>
    <div class="max-h-36 overflow-y-auto space-y-2 rounded-lg border border-emerald-200 p-3 bg-emerald-50/30">
        @foreach($products as $p)
            <label class="flex items-start gap-2 cursor-pointer {{ $p->quantity < 1 ? 'opacity-50' : '' }}">
                <input type="checkbox" name="product_ids[]" value="{{ $p->id }}"
                       class="mt-0.5 rounded border-slate-300 text-emerald-600"
                       @checked(in_array($p->id, array_map('intval', (array) $selectedProducts)))
                       @disabled($p->quantity < 1)>
                <span class="text-sm">{{ $p->name }} — ${{ number_format($p->price, 2) }} <span class="text-slate-400">({{ $p->quantity }} in stock)</span></span>
            </label>
        @endforeach
    </div>
</div>
@endif
<div>
    <label class="block font-medium mb-1">Employee</label>
    <select name="employee_id" required class="w-full rounded-lg border-slate-300">
        @foreach($employees as $e)
            <option value="{{ $e->id }}" @selected(old('employee_id', $appointment->employee_id) == $e->id)>{{ $e->name }}</option>
        @endforeach
    </select>
</div>
<div>
    <label class="block font-medium mb-1">Date</label>
    <input type="date" name="appointment_date" value="{{ old('appointment_date', $appointment->appointment_date->format('Y-m-d')) }}" required class="w-full rounded-lg border-slate-300">
</div>
<div>
    <label class="block font-medium mb-1">Time</label>
    <input type="time" name="start_time" value="{{ $startTime }}" required class="w-full rounded-lg border-slate-300">
</div>
<div>
    <label class="block font-medium mb-1">Status</label>
    <select name="status" required class="w-full rounded-lg border-slate-300">
        @foreach(['pending','confirmed','in_progress','completed','cancelled','no_show'] as $s)
            <option value="{{ $s }}" @selected(old('status', $appointment->status) === $s)>{{ str_replace('_', ' ', ucfirst($s)) }}</option>
        @endforeach
    </select>
</div>
<div>
    <label class="block font-medium mb-1">Notes</label>
    <textarea name="notes" rows="2" class="w-full rounded-lg border-slate-300">{{ old('notes', $appointment->notes) }}</textarea>
</div>
