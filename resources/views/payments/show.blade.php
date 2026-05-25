@extends('layouts.app')
@section('title', 'Invoice '.$invoice->invoice_number)

@section('content')
<div class="grid lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-xl border p-6 shadow-sm">
        <dl class="grid grid-cols-2 gap-4 text-sm mb-6">
            <div><dt class="text-slate-500">Client</dt><dd class="font-medium">{{ $invoice->client->name }}</dd></div>
            <div><dt class="text-slate-500">Date</dt><dd>{{ $invoice->invoice_date->format('M d, Y') }}</dd></div>
            <div><dt class="text-slate-500">Subtotal</dt><dd>${{ number_format($invoice->subtotal, 2) }}</dd></div>
            <div>
                <dt class="text-slate-500">Discount</dt>
                <dd class="{{ $invoice->discount > 0 ? 'text-emerald-600 font-medium' : '' }}">
                    @if($invoice->discount > 0 && $invoice->subtotal > 0)
                        -${{ number_format($invoice->discount, 2) }}
                        <span class="text-slate-500 font-normal">({{ number_format(($invoice->discount / $invoice->subtotal) * 100, 1) }}%)</span>
                    @else
                        —
                    @endif
                </dd>
            </div>
            <div><dt class="text-slate-500">Total</dt><dd class="font-bold">${{ number_format($invoice->total, 2) }}</dd></div>
            <div><dt class="text-slate-500">Paid</dt><dd class="text-emerald-600">${{ number_format($invoice->amount_paid, 2) }}</dd></div>
            <div><dt class="text-slate-500">Due</dt><dd class="text-amber-600 font-bold">${{ number_format($invoice->amount_due, 2) }}</dd></div>
        </dl>
        <h4 class="font-semibold mb-2">Items</h4>
        <ul class="text-sm space-y-1 mb-6">
            @foreach($invoice->items as $item)
                <li class="flex justify-between gap-4">
                    <span>
                        {{ $item->description }}
                        @if($item->quantity > 1)
                            <span class="text-slate-500">× {{ $item->quantity }}</span>
                        @endif
                    </span>
                    <span class="shrink-0">${{ number_format($item->line_total, 2) }}</span>
                </li>
            @endforeach
        </ul>
        @if($invoice->payments->count())
        <h4 class="font-semibold mb-2">Payments</h4>
        <ul class="text-sm space-y-1">
            @foreach($invoice->payments as $p)
                <li>{{ $p->paid_at->format('M d') }} — ${{ number_format($p->amount,2) }} ({{ $p->method }})</li>
            @endforeach
        </ul>
        @endif
    </div>

    <div class="space-y-6">
        @if($canApplyDiscount)
        <div class="bg-white rounded-xl border p-6 shadow-sm">
            <h3 class="font-semibold mb-1">Discount</h3>
            <p class="text-xs text-slate-500 mb-4">
                @if($maxDiscountPercent >= 100)
                    As admin you can apply any discount up to 100%.
                @else
                    Maximum discount for your role: <strong>{{ number_format($maxDiscountPercent, 0) }}%</strong>.
                @endif
            </p>
            <form method="POST" action="{{ route('payments.discount', $invoice) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="text-sm font-medium">Discount (%)</label>
                    <input type="number" name="discount_percent" step="0.01" min="0" max="{{ $maxDiscountPercent }}"
                           value="{{ $invoice->subtotal > 0 ? number_format(($invoice->discount / $invoice->subtotal) * 100, 2, '.', '') : 0 }}"
                           required class="w-full rounded-lg border-slate-300">
                </div>
                <button type="submit" class="w-full py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium hover:bg-fuchsia-700">
                    Apply discount
                </button>
            </form>
        </div>
        @endif

        @if($invoice->amount_due > 0)
        <div class="bg-white rounded-xl border p-6 shadow-sm">
            <h3 class="font-semibold mb-4">Collect Payment</h3>
            <form method="POST" action="{{ route('payments.collect', $invoice) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="text-sm font-medium">Amount (max ${{ number_format($invoice->amount_due, 2) }})</label>
                    <input type="number" step="0.01" name="amount" max="{{ $invoice->amount_due }}" value="{{ $invoice->amount_due }}" required class="w-full rounded-lg border-slate-300">
                </div>
                <div>
                    <label class="text-sm font-medium">Method</label>
                    <select name="method" class="w-full rounded-lg border-slate-300">
                        @foreach(['cash','card','transfer','other'] as $m)<option value="{{ $m }}">{{ ucfirst($m) }}</option>@endforeach
                    </select>
                </div>
                <button class="w-full py-2.5 bg-emerald-600 text-white rounded-lg font-medium">Record Payment</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
