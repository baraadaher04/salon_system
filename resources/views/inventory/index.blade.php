@extends('layouts.app')
@section('title', 'Inventory')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50"><tr>
                <th class="text-left px-6 py-3">Product</th>
                <th class="text-left px-6 py-3">SKU</th>
                <th class="text-left px-6 py-3">Qty</th>
                <th class="text-left px-6 py-3">Price</th>
                <th class="text-right px-6 py-3">Action</th>
            </tr></thead>
            <tbody class="divide-y">
                @foreach($products as $p)
                <tr class="{{ $p->isLowStock() ? 'bg-amber-50' : '' }}">
                    <td class="px-6 py-3 font-medium">{{ $p->name }}</td>
                    <td class="px-6 py-3 text-slate-500">{{ $p->sku ?? '—' }}</td>
                    <td class="px-6 py-3 {{ $p->isLowStock() ? 'text-amber-700 font-bold' : '' }}">{{ $p->quantity }}</td>
                    <td class="px-6 py-3">${{ number_format($p->price, 2) }}</td>
                    <td class="px-6 py-3 text-right">
                        @if($p->status === 'active' && $p->quantity > 0)
                            <button type="button"
                                    class="sell-product-btn inline-flex items-center px-3 py-1.5 rounded-lg bg-fuchsia-600 text-white text-xs font-medium hover:bg-fuchsia-700"
                                    data-product-id="{{ $p->id }}"
                                    data-product-name="{{ $p->name }}"
                                    data-product-price="{{ $p->price }}"
                                    data-product-qty="{{ $p->quantity }}">
                                Sell
                            </button>
                        @else
                            <span class="text-xs text-slate-400">Unavailable</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $products->links() }}
    </div>
    <div class="bg-white rounded-xl border p-6 shadow-sm h-fit">
        <h3 class="font-semibold mb-4">Add Product</h3>
        <form method="POST" action="{{ route('inventory.store') }}" class="space-y-3 text-sm">
            @csrf
            <input name="name" placeholder="Product name" required class="w-full rounded-lg border-slate-300">
            <input name="sku" placeholder="SKU" class="w-full rounded-lg border-slate-300">
            <input name="price" type="number" step="0.01" placeholder="Price" required class="w-full rounded-lg border-slate-300">
            <input name="quantity" type="number" value="0" class="w-full rounded-lg border-slate-300">
            <input name="supplier" placeholder="Supplier" class="w-full rounded-lg border-slate-300">
            <input name="low_stock_threshold" type="number" value="5" class="w-full rounded-lg border-slate-300">
            <select name="status" class="w-full rounded-lg border-slate-300"><option value="active">Active</option><option value="inactive">Inactive</option></select>
            <button class="w-full py-2 bg-fuchsia-600 text-white rounded-lg">Add Product</button>
        </form>
    </div>
</div>

<div id="sell-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div id="sell-modal-backdrop" class="absolute inset-0 bg-slate-900/50"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-white rounded-xl border shadow-xl p-6 text-sm">
            <div class="flex justify-between items-start mb-4">
                <div>
                    <h3 class="font-semibold text-lg text-slate-900">Sell product</h3>
                    <p id="sell-product-title" class="text-fuchsia-700 font-medium mt-1"></p>
                </div>
                <button type="button" id="sell-modal-close-x" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>
            <form method="POST" action="{{ route('inventory.sell') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="product_id" id="sell-product-id" value="{{ old('product_id') }}">
                <div>
                    <label class="block font-medium mb-1">Client *</label>
                    <select name="client_id" required class="w-full rounded-lg border-slate-300">
                        <option value="">— Select client —</option>
                        @foreach($clients as $c)
                            <option value="{{ $c->id }}" @selected(old('client_id') == $c->id)>{{ $c->name }} ({{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-medium mb-1">Quantity *</label>
                    <input type="number" name="quantity" id="sell-quantity" min="1" value="{{ old('quantity', 1) }}" required class="w-full rounded-lg border-slate-300">
                    <p id="sell-stock-hint" class="text-xs text-slate-500 mt-1"></p>
                </div>
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 flex justify-between">
                    <span class="text-slate-600">Line total</span>
                    <span id="sell-line-total" class="font-semibold text-slate-900">$0.00</span>
                </div>
                <p class="text-xs text-slate-500">Stock will decrease and a pending invoice will open under Payments.</p>
                <div class="flex gap-2 pt-1">
                    <button type="submit" class="flex-1 py-2.5 bg-fuchsia-600 text-white rounded-lg font-medium">Add to bill</button>
                    <button type="button" id="sell-modal-close" class="px-4 py-2.5 border border-slate-300 rounded-lg text-slate-600">Cancel</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if(old('product_id'))
<script>document.addEventListener('DOMContentLoaded', function () { document.getElementById('sell-modal')?.classList.remove('hidden'); });</script>
@endif

<script>
(function () {
    const modal = document.getElementById('sell-modal');
    const qtyInput = document.getElementById('sell-quantity');
    const totalEl = document.getElementById('sell-line-total');
    let unitPrice = 0;
    let maxQty = 1;

    function updateTotal() {
        const qty = Math.max(1, parseInt(qtyInput?.value || '1', 10));
        if (totalEl) totalEl.textContent = '$' + (unitPrice * qty).toFixed(2);
    }

    function openSellModal(btn) {
        document.getElementById('sell-product-id').value = btn.dataset.productId;
        document.getElementById('sell-product-title').textContent = btn.dataset.productName + ' — $' + parseFloat(btn.dataset.productPrice).toFixed(2);
        unitPrice = parseFloat(btn.dataset.productPrice) || 0;
        maxQty = parseInt(btn.dataset.productQty, 10) || 1;
        if (qtyInput) {
            qtyInput.max = maxQty;
            qtyInput.value = Math.min(parseInt(qtyInput.value || '1', 10), maxQty) || 1;
        }
        document.getElementById('sell-stock-hint').textContent = maxQty + ' in stock';
        updateTotal();
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeSellModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
    }

    document.querySelectorAll('.sell-product-btn').forEach(function (btn) {
        btn.addEventListener('click', function () { openSellModal(btn); });
    });
    qtyInput?.addEventListener('input', updateTotal);
    document.getElementById('sell-modal-close')?.addEventListener('click', closeSellModal);
    document.getElementById('sell-modal-close-x')?.addEventListener('click', closeSellModal);
    document.getElementById('sell-modal-backdrop')?.addEventListener('click', closeSellModal);
})();
</script>
@endsection
