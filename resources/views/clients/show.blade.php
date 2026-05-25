@extends('layouts.app')
@section('title', $client->name)

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border p-6 shadow-sm">
        <h3 class="font-semibold text-lg mb-4">Profile</h3>
        <dl class="space-y-2 text-sm">
            <div><dt class="text-slate-500">Phone</dt><dd class="font-medium">{{ $client->phone }}</dd></div>
            <div><dt class="text-slate-500">Email</dt><dd>{{ $client->email ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Last Visit</dt><dd>{{ $client->last_visit_at?->format('M d, Y') ?? '—' }}</dd></div>
            <div><dt class="text-slate-500">Loyalty Points</dt><dd class="text-fuchsia-600 font-bold">{{ $client->loyalty_points }}</dd></div>
        </dl>
        <a href="{{ route('clients.edit', $client) }}" class="mt-4 inline-block text-sm text-fuchsia-600">Edit profile</a>
    </div>
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white rounded-xl border shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b font-semibold">Appointment History</div>
            <div class="divide-y text-sm">
                @forelse($client->appointments->take(10) as $apt)
                    <div class="px-6 py-3 flex justify-between items-center gap-4">
                        <span>{{ $apt->servicesLabel() }} · {{ $apt->employee->name }}</span>
                        <span class="flex items-center gap-3 shrink-0">
                            <span class="text-slate-500">{{ $apt->appointment_date->format('M d') }} {{ substr($apt->start_time, 0, 5) }} — {{ $apt->status }}</span>
                            <a href="{{ route('appointments.edit', $apt) }}" class="text-fuchsia-600 font-medium hover:underline">Edit</a>
                        </span>
                    </div>
                @empty
                    <p class="px-6 py-4 text-slate-500">No appointments.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
