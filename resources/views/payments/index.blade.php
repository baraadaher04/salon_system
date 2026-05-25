@extends('layouts.app')
@section('title', 'Payments')

@section('content')
<div class="flex gap-4 mb-6">
    <form method="GET" class="flex gap-2 flex-1">
        <input name="search" value="{{ request('search') }}" placeholder="Client name..." class="rounded-lg border-slate-300 w-64">
        <select name="status" class="rounded-lg border-slate-300" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(['pending','completed','draft'] as $s)
                <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </form>
    <a href="{{ route('payments.history') }}" class="text-sm text-fuchsia-600 self-center">Payment history</a>
</div>
<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50"><tr>
            <th class="text-left px-6 py-3">Invoice</th>
            <th class="text-left px-6 py-3">Client</th>
            <th class="text-left px-6 py-3">Subtotal</th>
            <th class="text-left px-6 py-3">Discount</th>
            <th class="text-left px-6 py-3">Total</th>
            <th class="text-left px-6 py-3">Paid</th>
            <th class="text-left px-6 py-3">Due</th>
            <th></th>
        </tr></thead>
        <tbody class="divide-y">
            @foreach($invoices as $inv)
            <tr class="hover:bg-slate-50">
                <td class="px-6 py-3 font-mono">{{ $inv->invoice_number }}</td>
                <td class="px-6 py-3">{{ $inv->client->name }}</td>
                <td class="px-6 py-3">${{ number_format($inv->subtotal, 2) }}</td>
                <td class="px-6 py-3 {{ $inv->discount > 0 ? 'text-emerald-600' : 'text-slate-400' }}">
                    {{ $inv->discount > 0 ? '-$'.number_format($inv->discount, 2) : '—' }}
                </td>
                <td class="px-6 py-3 font-medium">${{ number_format($inv->total, 2) }}</td>
                <td class="px-6 py-3 text-emerald-600">${{ number_format($inv->amount_paid, 2) }}</td>
                <td class="px-6 py-3 {{ $inv->amount_due > 0 ? 'text-amber-600 font-medium' : '' }}">${{ number_format($inv->amount_due, 2) }}</td>
                <td class="px-6 py-3 text-right"><a href="{{ route('payments.show', $inv) }}" class="text-fuchsia-600">View</a></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    {{ $invoices->links() }}
</div>
@endsection
