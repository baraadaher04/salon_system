@extends('layouts.app')
@section('title', 'Employees')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border shadow-sm divide-y">
        @foreach($employees as $emp)
        <div class="px-6 py-4 flex justify-between">
            <div>
                <p class="font-medium">{{ $emp->name }}</p>
                <p class="text-sm text-slate-500">{{ $emp->job_title }} · {{ $emp->email }}</p>
            </div>
            <span class="text-xs px-2 py-1 rounded-full bg-fuchsia-50 text-fuchsia-700">{{ $emp->getRoleNames()->first() }}</span>
        </div>
        @endforeach
        {{ $employees->links() }}
    </div>
    <div class="bg-white rounded-xl border p-6 shadow-sm h-fit">
        <h3 class="font-semibold mb-4">Add Employee</h3>
        <form method="POST" action="{{ route('employees.store') }}" class="space-y-3 text-sm">
            @csrf
            <input name="name" placeholder="Full name" required class="w-full rounded-lg border-slate-300">
            <input name="email" type="email" placeholder="Email" required class="w-full rounded-lg border-slate-300">
            <input name="phone" placeholder="Phone" class="w-full rounded-lg border-slate-300">
            <input name="job_title" placeholder="Job title" class="w-full rounded-lg border-slate-300">
            <input name="password" type="password" placeholder="Password" required class="w-full rounded-lg border-slate-300">
            <select name="role" class="w-full rounded-lg border-slate-300">
                @foreach($roles as $r)<option value="{{ $r->name }}">{{ ucfirst($r->name) }}</option>@endforeach
            </select>
            <button class="w-full py-2 bg-fuchsia-600 text-white rounded-lg">Create</button>
        </form>
    </div>
</div>
@endsection
