@extends('layouts.app')
@section('title', 'Dashboard')
@section('subtitle', 'Today at a glance')

@section('content')
@php
    $statCards = [
        ['Today Appointments', $stats['today_appointments'], 'fuchsia', true],
        ['Revenue Today', '$'.number_format($stats['revenue_today'], 2), 'emerald', true],
        ['Pending Due', '$'.number_format($stats['pending_due'], 2), 'amber', true],
        ['Profit (Month)', '$'.number_format($stats['profit_month'], 2), 'rose', auth()->user()->can('view expenses')],
    ];
@endphp
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
    @foreach($statCards as [$label, $value, $color, $show])
        @if($show)
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-sm">
            <p class="text-sm text-slate-500">{{ $label }}</p>
            <p class="text-2xl font-bold text-{{ $color }}-600 mt-1">{{ $value }}</p>
        </div>
        @endif
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
            <h3 class="font-semibold">Upcoming Appointments</h3>
            <a href="{{ route('appointments.index') }}" class="text-sm text-fuchsia-600 hover:underline">View all</a>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($upcoming as $apt)
                <div class="px-6 py-4 flex justify-between items-center hover:bg-slate-50">
                    <div>
                        <p class="font-medium">{{ $apt->client->name }}</p>
                        <p class="text-sm text-slate-500">{{ $apt->servicesLabel() }} · {{ $apt->employee->name }}</p>
                    </div>
                    <div class="text-right text-sm">
                        <p class="font-medium">{{ $apt->appointment_date->format('M d') }} {{ substr($apt->start_time, 0, 5) }}</p>
                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-xs bg-fuchsia-50 text-fuchsia-700">{{ $apt->status }}</span>
                    </div>
                </div>
            @empty
                <p class="px-6 py-8 text-slate-500 text-sm">No upcoming appointments.</p>
            @endforelse
        </div>
    </div>

    <div class="space-y-6">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
            <h3 class="font-semibold mb-4">Quick Stats</h3>
            <ul class="space-y-3 text-sm">
                <li class="flex justify-between"><span class="text-slate-500">Total Clients</span><span class="font-semibold">{{ $stats['clients_total'] }}</span></li>
                <li class="flex justify-between"><span class="text-slate-500">Pending Today</span><span class="font-semibold">{{ $stats['pending_appointments'] }}</span></li>
                <li class="flex justify-between"><span class="text-slate-500">Revenue (Month)</span><span class="font-semibold">${{ number_format($stats['revenue_month'], 2) }}</span></li>
                <li class="flex justify-between"><span class="text-slate-500">Low Stock Items</span><span class="font-semibold text-amber-600">{{ $stats['low_stock'] }}</span></li>
            </ul>
        </div>

        @if($lowStockProducts->isNotEmpty())
        <div class="bg-amber-50 rounded-xl border border-amber-200 p-6">
            <h3 class="font-semibold text-amber-900 mb-3">Low Stock Alert</h3>
            <ul class="space-y-2 text-sm text-amber-800">
                @foreach($lowStockProducts as $p)
                    <li>{{ $p->name }} — <strong>{{ $p->quantity }}</strong> left</li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
</div>
@endsection
