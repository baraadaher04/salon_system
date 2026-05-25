@extends('layouts.app')
@section('title', 'Edit Appointment')
@section('subtitle', $appointment->client->name)

@section('content')
<div class="max-w-xl bg-white rounded-xl border shadow-sm p-6">
    <form method="POST" action="{{ route('appointments.update', $appointment) }}" class="space-y-3 text-sm">
        @csrf @method('PUT')
        @include('appointments._form')
        <div class="flex gap-3 pt-2">
            <button type="submit" class="flex-1 py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium">Save changes</button>
            <a href="{{ route('appointments.index', ['view' => 'daily', 'date' => $appointment->appointment_date->format('Y-m-d'), 'picked' => 1]) }}"
               class="px-4 py-2.5 border border-slate-300 rounded-lg text-slate-600 text-center">Cancel</a>
        </div>
    </form>
</div>
@endsection
