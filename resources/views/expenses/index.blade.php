@extends('layouts.app')
@section('title', 'Expenses')

@section('content')
<div class="flex justify-between items-center mb-6">
    <form method="GET" class="flex gap-2 text-sm">
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-lg border-slate-300">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-lg border-slate-300">
        <button class="px-3 py-2 bg-slate-800 text-white rounded-lg">Filter</button>
    </form>
    <p class="text-lg font-bold text-rose-600">Total: ${{ number_format($total, 2) }}</p>
</div>
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border shadow-sm divide-y">
        @foreach($expenses as $exp)
        <div class="px-6 py-4 flex justify-between items-center">
            <div>
                <p class="font-medium">{{ $exp->title }}</p>
                <p class="text-xs text-slate-500">{{ $exp->expense_date->format('M d, Y') }} · {{ ucfirst($exp->type) }}</p>
            </div>
            <span class="font-semibold">${{ number_format($exp->amount, 2) }}</span>
        </div>
        @endforeach
        {{ $expenses->links() }}
    </div>
    <div class="bg-white rounded-xl border p-6 shadow-sm h-fit">
        <h3 class="font-semibold mb-4">Record Expense</h3>
        <form method="POST" action="{{ route('expenses.store') }}" class="space-y-3 text-sm">
            @csrf
            <input name="title" placeholder="Title" required class="w-full rounded-lg border-slate-300">
            <input name="amount" type="number" step="0.01" placeholder="Amount" required class="w-full rounded-lg border-slate-300">
            <input name="expense_date" type="date" value="{{ date('Y-m-d') }}" class="w-full rounded-lg border-slate-300">
            <select name="type" class="w-full rounded-lg border-slate-300">
                @foreach(['salary','rent','utilities','product_purchase','other'] as $t)
                    <option value="{{ $t }}">{{ ucfirst(str_replace('_',' ',$t)) }}</option>
                @endforeach
            </select>
            <button class="w-full py-2 bg-rose-600 text-white rounded-lg">Save</button>
        </form>
    </div>
</div>
@endsection
