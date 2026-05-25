@extends('layouts.app')
@section('title', 'Appointments')
@section('subtitle')
    @if($view === 'weekly')
        Weekly appointments
    @elseif($view === 'monthly')
        Monthly appointments
    @else
        Today's appointments · book & manage
    @endif
@endsection

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border shadow-sm overflow-hidden">
        @include('appointments._period-filter', ['filterRoute' => 'appointments.index'])
        <div class="divide-y">
            @include('appointments._appointment-rows', [
                'emptyMessage' => $view === 'daily'
                    ? 'No appointments for this day.'
                    : ($view === 'weekly' ? 'No appointments this week.' : 'No appointments this month.'),
            ])
        </div>
    </div>

    <div class="bg-white rounded-xl border shadow-sm p-6">
        <h3 class="font-semibold mb-4">New Appointment</h3>
        <div id="date-mismatch-hint" class="hidden mb-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 px-3 py-2 text-xs">
            The booking date is different from the day shown on the left. The list will switch to the booking date after you save.
        </div>
        <form method="POST" action="{{ route('appointments.store') }}" class="space-y-3 text-sm" id="appointment-form">
            @csrf
            <div>
                <label class="block font-medium mb-1">Client</label>
                <input type="search" id="client-filter" placeholder="Search name or phone..."
                       class="w-full rounded-lg border-slate-300 mb-2 text-sm">
                <div class="flex gap-2">
                    <select name="client_id" id="client-select" required class="flex-1 min-w-0 rounded-lg border-slate-300">
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" data-label="{{ strtolower($c->name.' '.$c->phone) }}"
                                @selected(old('client_id', request('client_id')) == $c->id)>{{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                    <button type="button" id="client-modal-open" title="View or edit client"
                            class="shrink-0 w-10 h-10 flex items-center justify-center rounded-lg border border-fuchsia-200 bg-fuchsia-50 text-fuchsia-700 font-bold text-lg hover:bg-fuchsia-100">
                        +
                    </button>
                </div>
                <p class="text-xs text-slate-500 mt-1">Returning client? Search by phone, or tap + to view or edit details.</p>
            </div>
            <div>
                <label class="block font-medium mb-1">Services & products</label>
                <button type="button" id="services-modal-open"
                        class="w-full flex items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 text-left hover:border-fuchsia-300 hover:bg-fuchsia-50/50 transition">
                    <span class="min-w-0">
                        <span id="services-summary-label" class="block text-slate-800 font-medium truncate">Choose services</span>
                        <span id="services-summary-meta" class="block text-xs text-slate-500 mt-0.5">Tap to open service list</span>
                    </span>
                    <span class="shrink-0 w-8 h-8 flex items-center justify-center rounded-lg bg-white border border-slate-200 text-fuchsia-600 font-semibold">+</span>
                </button>
                <div id="services-hidden-inputs" class="hidden"></div>
            </div>
            <div>
                <label class="block font-medium mb-1">Employee</label>
                <select name="employee_id" required class="w-full rounded-lg border-slate-300">
                    @foreach($employees as $e)<option value="{{ $e->id }}">{{ $e->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="block font-medium mb-1">Date</label>
                <input type="date" name="appointment_date" id="appointment-date" value="{{ old('appointment_date', $bookingDate) }}" required class="w-full rounded-lg border-slate-300">
                <input type="hidden" name="view" value="{{ $view }}">
            </div>
            <div>
                <label class="block font-medium mb-1">Time</label>
                <input type="time" name="start_time" value="{{ old('start_time') }}" required class="w-full rounded-lg border-slate-300">
            </div>
            <button type="submit" class="w-full py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium">Book</button>
        </form>
    </div>
</div>

@php
    $selectedServiceIds = array_map('intval', (array) old('service_ids', []));
    $selectedProductIds = array_map('intval', (array) old('product_ids', []));
@endphp

<div id="services-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div id="services-modal-backdrop" class="absolute inset-0 bg-slate-900/50"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="relative w-full max-w-4xl bg-white rounded-xl border shadow-xl flex flex-col max-h-[90vh] text-sm" role="dialog" aria-labelledby="services-modal-title">
            <div class="px-5 py-4 border-b shrink-0">
                <div class="flex justify-between items-start gap-2">
                    <div>
                        <h3 id="services-modal-title" class="font-semibold text-lg text-slate-900">Services & products</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Salon services and inventory items (new products from Inventory appear here)</p>
                    </div>
                    <button type="button" id="services-modal-close-x" class="text-slate-400 hover:text-slate-600 text-xl leading-none" aria-label="Close">&times;</button>
                </div>
                <input type="search" id="services-modal-search" placeholder="Search services or products..."
                       class="mt-3 w-full rounded-lg border-slate-300 text-sm">
            </div>
            <div class="flex-1 overflow-y-auto px-5 py-4 space-y-6" id="services-modal-list">
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-fuchsia-700 mb-3">Salon services</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($services as $s)
                            @php $categoryName = $s->category?->name ?? 'Other'; @endphp
                            <label class="item-picker-card relative flex flex-col p-3 rounded-xl border border-slate-200 cursor-pointer hover:border-fuchsia-300 hover:bg-fuchsia-50/40 transition has-[:checked]:border-fuchsia-500 has-[:checked]:bg-fuchsia-50 has-[:checked]:ring-2 has-[:checked]:ring-fuchsia-200 min-h-[7.5rem]"
                                   data-search="{{ strtolower($s->name.' '.$categoryName.' service') }}">
                                <input type="checkbox" value="{{ $s->id }}" class="appointment-picker service-picker absolute top-3 right-3 rounded border-slate-300 text-fuchsia-600"
                                       data-kind="service"
                                       data-name="{{ $s->name }}"
                                       data-price="{{ $s->price }}"
                                       data-duration="{{ $s->duration_minutes }}"
                                       @checked(in_array($s->id, $selectedServiceIds))>
                                <span class="text-[10px] font-semibold uppercase tracking-wide text-fuchsia-600 pr-6">{{ $categoryName }}</span>
                                <span class="font-medium text-slate-800 mt-1 leading-snug pr-4">{{ $s->name }}</span>
                                <span class="text-xs text-slate-500 mt-auto pt-2">{{ $s->duration_minutes }} min</span>
                                <span class="text-sm font-semibold text-fuchsia-700 mt-1">${{ number_format($s->price, 2) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                @if($products->isNotEmpty())
                <div>
                    <h4 class="text-xs font-semibold uppercase tracking-wide text-emerald-700 mb-3">Inventory products</h4>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        @foreach($products as $p)
                            <label class="item-picker-card relative flex flex-col p-3 rounded-xl border border-slate-200 transition min-h-[7.5rem] {{ $p->quantity > 0 ? 'cursor-pointer hover:border-emerald-300 hover:bg-emerald-50/40 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 has-[:checked]:ring-2 has-[:checked]:ring-emerald-200' : 'opacity-50 cursor-not-allowed' }}"
                                   data-search="{{ strtolower($p->name.' '.$p->sku.' product inventory') }}">
                                <input type="checkbox" value="{{ $p->id }}" class="appointment-picker product-picker absolute top-3 right-3 rounded border-slate-300 text-emerald-600"
                                       data-kind="product"
                                       data-name="{{ $p->name }}"
                                       data-price="{{ $p->price }}"
                                       data-duration="0"
                                       @checked(in_array($p->id, $selectedProductIds))
                                       @disabled($p->quantity < 1)>
                                <span class="text-[10px] font-semibold uppercase tracking-wide text-emerald-600 pr-6">Inventory</span>
                                <span class="font-medium text-slate-800 mt-1 leading-snug pr-4">{{ $p->name }}</span>
                                <span class="text-xs text-slate-500 mt-auto pt-2">{{ $p->quantity }} in stock</span>
                                <span class="text-sm font-semibold text-emerald-700 mt-1">${{ number_format($p->price, 2) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
            <div class="px-5 py-4 border-t bg-slate-50 shrink-0 rounded-b-xl">
                <div class="flex justify-between text-xs text-slate-600 mb-3">
                    <span><span id="services-modal-count" class="font-semibold text-slate-800">0</span> selected</span>
                    <span><span id="services-modal-duration" class="font-semibold text-slate-800">0</span> min · $<span id="services-modal-total">0.00</span></span>
                </div>
                <button type="button" id="services-modal-apply" class="w-full py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium hover:bg-fuchsia-700">
                    Apply selection
                </button>
            </div>
        </div>
    </div>
</div>

<div id="client-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div id="client-modal-backdrop" class="absolute inset-0 bg-slate-900/50"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white rounded-xl border shadow-xl p-6 max-h-[90vh] overflow-y-auto text-sm" role="dialog" aria-labelledby="client-modal-title">
            <div class="flex justify-between items-start mb-4 gap-2">
                <h3 id="client-modal-title" class="font-semibold text-lg text-slate-900">Client information</h3>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" id="client-modal-new" class="text-xs text-fuchsia-600 font-medium hover:underline">New client</button>
                    <button type="button" id="client-modal-close-x" class="text-slate-400 hover:text-slate-600 text-xl leading-none" aria-label="Close">&times;</button>
                </div>
            </div>
            <p id="client-modal-subtitle" class="text-xs text-slate-500 mb-4 hidden"></p>
            <form id="client-modal-form" class="space-y-3">
                <input type="hidden" id="modal-client-id" value="">
                <div>
                    <label class="block font-medium mb-1">Name *</label>
                    <input type="text" id="modal-name" name="name" required class="w-full rounded-lg border-slate-300">
                </div>
                <div>
                    <label class="block font-medium mb-1">Phone *</label>
                    <input type="text" id="modal-phone" name="phone" required class="w-full rounded-lg border-slate-300">
                </div>
                <div>
                    <label class="block font-medium mb-1">Email</label>
                    <input type="email" id="modal-email" name="email" class="w-full rounded-lg border-slate-300">
                </div>
                <div>
                    <label class="block font-medium mb-1">Gender</label>
                    <select id="modal-gender" name="gender" class="w-full rounded-lg border-slate-300">
                        <option value="">—</option>
                        @foreach(['female','male','other'] as $g)
                            <option value="{{ $g }}">{{ ucfirst($g) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium mb-1">Address</label>
                    <textarea id="modal-address" name="address" rows="2" class="w-full rounded-lg border-slate-300"></textarea>
                </div>
                <div>
                    <label class="block font-medium mb-1">Notes</label>
                    <textarea id="modal-notes" name="notes" rows="2" class="w-full rounded-lg border-slate-300"></textarea>
                </div>
                <p id="modal-error" class="hidden text-red-600 text-xs"></p>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="flex-1 py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium">Save</button>
                    <button type="button" id="client-modal-close" class="px-4 py-2.5 border border-slate-300 rounded-lg text-slate-600">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    window.clientsById = @json($clients->keyBy('id'));
    window.initialServiceIds = @json($selectedServiceIds);
</script>
<script>
(function () {
    const filter = document.getElementById('client-filter');
    const select = document.getElementById('client-select');
    const listDate = document.getElementById('list-date');
    const bookingDate = document.getElementById('appointment-date');
    const dateHint = document.getElementById('date-mismatch-hint');
    const form = document.getElementById('appointment-form');

    function syncDateHint() {
        if (!listDate || !bookingDate || !dateHint) return;
        dateHint.classList.toggle('hidden', listDate.value === bookingDate.value);
    }

    if (listDate && bookingDate) {
        listDate.addEventListener('change', function () {
            bookingDate.value = listDate.value;
            syncDateHint();
        });
        bookingDate.addEventListener('change', syncDateHint);
        syncDateHint();
    }

    const servicesModal = document.getElementById('services-modal');
    const servicesHidden = document.getElementById('services-hidden-inputs');
    const servicesSummaryLabel = document.getElementById('services-summary-label');
    const servicesSummaryMeta = document.getElementById('services-summary-meta');
    const pickerCheckboxes = document.querySelectorAll('.appointment-picker');

    function getSelectedPickers() {
        return Array.from(pickerCheckboxes).filter(function (cb) { return cb.checked && !cb.disabled; });
    }

    function syncHiddenPickerInputs() {
        if (!servicesHidden) return;
        servicesHidden.innerHTML = '';
        getSelectedPickers().forEach(function (cb) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = cb.dataset.kind === 'product' ? 'product_ids[]' : 'service_ids[]';
            input.value = cb.value;
            servicesHidden.appendChild(input);
        });
    }

    function updateServicesModalTotals() {
        const selected = getSelectedPickers();
        let total = 0;
        let duration = 0;
        selected.forEach(function (cb) {
            total += parseFloat(cb.dataset.price) || 0;
            duration += parseInt(cb.dataset.duration, 10) || 0;
        });
        const countEl = document.getElementById('services-modal-count');
        const durationEl = document.getElementById('services-modal-duration');
        const totalEl = document.getElementById('services-modal-total');
        if (countEl) countEl.textContent = String(selected.length);
        if (durationEl) durationEl.textContent = String(duration);
        if (totalEl) totalEl.textContent = total.toFixed(2);
    }

    function updateServicesSummary() {
        const selected = getSelectedPickers();
        if (!servicesSummaryLabel || !servicesSummaryMeta) return;
        if (selected.length === 0) {
            servicesSummaryLabel.textContent = 'Choose services';
            servicesSummaryMeta.textContent = 'Tap to open services & products';
            return;
        }
        const names = selected.map(function (cb) { return cb.dataset.name; });
        let total = 0;
        let duration = 0;
        selected.forEach(function (cb) {
            total += parseFloat(cb.dataset.price) || 0;
            duration += parseInt(cb.dataset.duration, 10) || 0;
        });
        servicesSummaryLabel.textContent = names.length <= 2 ? names.join(', ') : names.slice(0, 2).join(', ') + ' +' + (names.length - 2);
        servicesSummaryMeta.textContent = selected.length + ' item' + (selected.length > 1 ? 's' : '') + ' · ' + duration + ' min · $' + total.toFixed(2);
    }

    function openServicesModal() {
        servicesModal?.classList.remove('hidden');
        servicesModal?.setAttribute('aria-hidden', 'false');
        updateServicesModalTotals();
    }

    function closeServicesModal() {
        servicesModal?.classList.add('hidden');
        servicesModal?.setAttribute('aria-hidden', 'true');
    }

    function applyServicesSelection() {
        syncHiddenPickerInputs();
        updateServicesSummary();
        closeServicesModal();
    }

    document.getElementById('services-modal-open')?.addEventListener('click', openServicesModal);
    document.getElementById('services-modal-close-x')?.addEventListener('click', closeServicesModal);
    document.getElementById('services-modal-backdrop')?.addEventListener('click', closeServicesModal);
    document.getElementById('services-modal-apply')?.addEventListener('click', applyServicesSelection);

    document.getElementById('services-modal-search')?.addEventListener('input', function (e) {
        const q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('.item-picker-card').forEach(function (card) {
            const match = !q || (card.dataset.search || '').includes(q);
            card.classList.toggle('hidden', !match);
        });
    });

    pickerCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', updateServicesModalTotals);
    });

    applyServicesSelection();

    if (form) {
        form.addEventListener('submit', function (e) {
            syncHiddenPickerInputs();
            if (getSelectedPickers().length === 0) {
                e.preventDefault();
                openServicesModal();
                alert('Please select at least one service or product.');
            }
        });
    }

    if (!filter || !select) return;
    const options = Array.from(select.options);
    filter.addEventListener('input', function () {
        const q = filter.value.trim().toLowerCase();
        let firstVisible = null;
        options.forEach(function (opt) {
            const show = !q || (opt.dataset.label || '').includes(q);
            opt.hidden = !show;
            if (show && !firstVisible) firstVisible = opt;
        });
        if (firstVisible && q) select.value = firstVisible.value;
    });

    const modal = document.getElementById('client-modal');
    const modalForm = document.getElementById('client-modal-form');
    const modalOpen = document.getElementById('client-modal-open');
    const modalError = document.getElementById('modal-error');
    const modalSubtitle = document.getElementById('client-modal-subtitle');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

    function fillModal(client) {
        document.getElementById('modal-client-id').value = client?.id || '';
        document.getElementById('modal-name').value = client?.name || '';
        document.getElementById('modal-phone').value = client?.phone || '';
        document.getElementById('modal-email').value = client?.email || '';
        document.getElementById('modal-gender').value = client?.gender || '';
        document.getElementById('modal-address').value = client?.address || '';
        document.getElementById('modal-notes').value = client?.notes || '';
        if (modalSubtitle) {
            if (client?.id) {
                modalSubtitle.textContent = 'Edit this client or save to keep their profile up to date.';
                modalSubtitle.classList.remove('hidden');
            } else {
                modalSubtitle.textContent = 'Add a new client — same form as Add Client page.';
                modalSubtitle.classList.remove('hidden');
            }
        }
    }

    function openClientModal() {
        const id = select.value;
        const client = id && window.clientsById ? window.clientsById[id] : null;
        fillModal(client);
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        if (modalError) modalError.classList.add('hidden');
    }

    function closeClientModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
    }

    function upsertSelectOption(client) {
        const label = (client.name + ' (' + client.phone + ')').toLowerCase();
        let opt = select.querySelector('option[value="' + client.id + '"]');
        if (!opt) {
            opt = document.createElement('option');
            opt.value = client.id;
            select.appendChild(opt);
            options.push(opt);
        }
        opt.textContent = client.name + ' (' + client.phone + ')';
        opt.dataset.label = label;
        select.value = String(client.id);
        window.clientsById[client.id] = client;
    }

    modalOpen?.addEventListener('click', openClientModal);
    document.getElementById('client-modal-new')?.addEventListener('click', function () {
        fillModal(null);
        if (modalError) modalError.classList.add('hidden');
    });
    document.getElementById('client-modal-close')?.addEventListener('click', closeClientModal);
    document.getElementById('client-modal-close-x')?.addEventListener('click', closeClientModal);
    document.getElementById('client-modal-backdrop')?.addEventListener('click', closeClientModal);

    modalForm?.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!csrf) return;
        const id = document.getElementById('modal-client-id').value;
        const payload = {
            name: document.getElementById('modal-name').value,
            phone: document.getElementById('modal-phone').value,
            email: document.getElementById('modal-email').value || null,
            gender: document.getElementById('modal-gender').value || null,
            address: document.getElementById('modal-address').value || null,
            notes: document.getElementById('modal-notes').value || null,
        };
        const url = id
            ? '/clients/' + id
            : '{{ route('clients.store') }}';
        const method = id ? 'PUT' : 'POST';
        try {
            const res = await fetch(url, {
                method: method,
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (!res.ok) {
                const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Could not save client.');
                if (modalError) {
                    modalError.textContent = msg;
                    modalError.classList.remove('hidden');
                }
                return;
            }
            upsertSelectOption(data.client);
            closeClientModal();
        } catch (err) {
            if (modalError) {
                modalError.textContent = 'Could not save client. Please try again.';
                modalError.classList.remove('hidden');
            }
        }
    });
})();
</script>
@endsection
