@extends('layouts.app')
@section('title', 'Calendar')
@section('subtitle')
    @if($view === 'weekly')
        Weekly calendar
    @elseif($view === 'monthly')
        Monthly calendar
    @else
        Daily calendar
    @endif
@endsection

@section('content')
<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    @include('appointments._period-filter', ['filterRoute' => 'appointments.calendar'])
    <div class="divide-y">
        @include('appointments._appointment-rows', [
            'emptyMessage' => $view === 'daily'
                ? 'No appointments for this day.'
                : ($view === 'weekly' ? 'No appointments this week.' : 'No appointments this month.'),
        ])
    </div>
</div>
@endsection
