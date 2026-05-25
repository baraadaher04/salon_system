@extends('layouts.app')
@section('title', 'Salon Settings')

@section('content')
<div class="max-w-lg bg-white rounded-xl border p-8 shadow-sm">
    <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
        @csrf @method('PUT')
        <div><label class="text-sm font-medium">Salon Name</label><input name="name" value="{{ $settings->name }}" required class="w-full rounded-lg border-slate-300 mt-1"></div>
        <div><label class="text-sm font-medium">Phone</label><input name="phone" value="{{ $settings->phone }}" class="w-full rounded-lg border-slate-300 mt-1"></div>
        <div><label class="text-sm font-medium">Email</label><input name="email" type="email" value="{{ $settings->email }}" class="w-full rounded-lg border-slate-300 mt-1"></div>
        <div><label class="text-sm font-medium">Address</label><textarea name="address" rows="2" class="w-full rounded-lg border-slate-300 mt-1">{{ $settings->address }}</textarea></div>
        <div><label class="text-sm font-medium">Currency</label><input name="currency" value="{{ $settings->currency }}" class="w-full rounded-lg border-slate-300 mt-1"></div>
        <div><label class="text-sm font-medium">Loyalty points per visit</label><input name="loyalty_points_per_visit" type="number" value="{{ $settings->loyalty_points_per_visit }}" class="w-full rounded-lg border-slate-300 mt-1"></div>
        <div><label class="text-sm font-medium">Low stock threshold</label><input name="low_stock_threshold" type="number" value="{{ $settings->low_stock_threshold }}" class="w-full rounded-lg border-slate-300 mt-1"></div>
        <button class="w-full py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium">Save Settings</button>
    </form>
</div>
@endsection
