@extends('layouts.app')
@section('title', 'Edit Client')

@section('content')
<div class="max-w-xl bg-white rounded-xl border border-slate-200 shadow-sm p-8">
    <form method="POST" action="{{ route('clients.update', $client) }}" class="space-y-4">
        @csrf @method('PUT')
        @include('clients._form')
        <button type="submit" class="w-full py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium">Update</button>
    </form>
</div>
@endsection
