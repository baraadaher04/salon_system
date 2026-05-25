@extends('layouts.app')
@section('title', 'Payment History')

@section('content')
<div class="bg-white rounded-xl border shadow-sm overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-slate-50"><tr>
            <th class="text-left px-6 py-3">Date</th>
            <th class="text-left px-6 py-3">Client</th>
            <th class="text-left px-6 py-3">Invoice</th>
            <th class="text-left px-6 py-3">Amount</th>
            <th class="text-left px-6 py-3">Method</th>
        </tr></thead>
        <tbody class="divide-y">
            @foreach($payments as $p)
            <tr>
                <td class="px-6 py-3">{{ $p->paid_at->format('M d, Y') }}</td>
                <td class="px-6 py-3">{{ $p->client->name }}</td>
                <td class="px-6 py-3 font-mono text-xs">{{ $p->invoice->invoice_number }}</td>
                <td class="px-6 py-3 font-medium text-emerald-600">${{ number_format($p->amount, 2) }}</td>
                <td class="px-6 py-3">{{ ucfirst($p->method) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    {{ $payments->links() }}
</div>
@endsection
