@extends('layouts.app')
@section('title', 'Reports')

@section('content')
<form method="GET" class="flex flex-wrap gap-3 mb-6 items-end">
    <div>
        <label class="text-sm font-medium">From</label>
        <input type="date" name="from" value="{{ $from }}" class="block rounded-lg border-slate-300 mt-1">
    </div>
    <div>
        <label class="text-sm font-medium">To</label>
        <input type="date" name="to" value="{{ $to }}" class="block rounded-lg border-slate-300 mt-1">
    </div>
    <button class="px-4 py-2 bg-fuchsia-600 text-white rounded-lg text-sm">Apply</button>
    <a href="{{ route('reports.pdf', ['from'=>$from,'to'=>$to]) }}" class="px-4 py-2 border border-slate-300 rounded-lg text-sm">Export PDF</a>
</form>

<div class="grid sm:grid-cols-3 gap-4 mb-8">
    <div class="bg-white rounded-xl border p-6 shadow-sm">
        <p class="text-sm text-slate-500">Revenue</p>
        <p class="text-2xl font-bold text-emerald-600">${{ number_format($revenue, 2) }}</p>
    </div>
    <div class="bg-white rounded-xl border p-6 shadow-sm">
        <p class="text-sm text-slate-500">Expenses</p>
        <p class="text-2xl font-bold text-rose-600">${{ number_format($expenses, 2) }}</p>
    </div>
    <div class="bg-white rounded-xl border p-6 shadow-sm">
        <p class="text-sm text-slate-500">Profit</p>
        <p class="text-2xl font-bold text-fuchsia-600">${{ number_format($revenue - $expenses, 2) }}</p>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border p-6 shadow-sm">
        <h3 class="font-semibold mb-4">Revenue by Payment Method</h3>
        <ul class="space-y-2 text-sm">
            @forelse($revenueByMethod as $row)
                <li class="flex justify-between"><span>{{ ucfirst($row->method) }}</span><span class="font-medium">${{ number_format($row->total, 2) }}</span></li>
            @empty
                <li class="text-slate-500">No data</li>
            @endforelse
        </ul>
    </div>
    <div class="bg-white rounded-xl border p-6 shadow-sm">
        <h3 class="font-semibold mb-4">Top Services</h3>
        <ul class="space-y-2 text-sm">
            @forelse($topServices as $row)
                <li class="flex justify-between"><span>{{ $row->description }}</span><span class="font-medium">${{ number_format($row->total, 2) }}</span></li>
            @empty
                <li class="text-slate-500">No data</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
