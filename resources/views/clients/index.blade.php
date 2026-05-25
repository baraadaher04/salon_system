@extends('layouts.app')
@section('title', 'Clients')
@section('subtitle', 'Manage client profiles & loyalty')

@section('content')
<div class="flex flex-col sm:flex-row gap-4 justify-between mb-6">
    <form method="GET" class="flex gap-2">
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name or phone..."
               class="rounded-lg border-slate-300 shadow-sm focus:border-fuchsia-500 focus:ring-fuchsia-500 w-64">
        <button class="px-4 py-2 bg-slate-800 text-white rounded-lg text-sm">Search</button>
    </form>
    <a href="{{ route('clients.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-fuchsia-600 text-white rounded-lg text-sm font-medium hover:bg-fuchsia-700">+ Add Client</a>
</div>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50 text-slate-600">
            <tr>
                <th class="text-left px-6 py-3">Name</th>
                <th class="text-left px-6 py-3">Phone</th>
                <th class="text-left px-6 py-3">Last Visit</th>
                <th class="text-left px-6 py-3">Loyalty</th>
                <th class="px-6 py-3"></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($clients as $client)
                <tr class="hover:bg-slate-50">
                    <td class="px-6 py-4 font-medium">{{ $client->name }}</td>
                    <td class="px-6 py-4">{{ $client->phone }}</td>
                    <td class="px-6 py-4">{{ $client->last_visit_at?->format('M d, Y') ?? '—' }}</td>
                    <td class="px-6 py-4"><span class="px-2 py-1 bg-fuchsia-50 text-fuchsia-700 rounded-full text-xs">{{ $client->loyalty_points }} pts</span></td>
                    <td class="px-6 py-4 text-right space-x-2">
                        <a href="{{ route('clients.show', $client) }}" class="text-fuchsia-600 hover:underline">View</a>
                        <a href="{{ route('clients.edit', $client) }}" class="text-slate-600 hover:underline">Edit</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-6 py-8 text-slate-500">No clients yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="px-6 py-4">{{ $clients->links() }}</div>
</div>
@endsection
