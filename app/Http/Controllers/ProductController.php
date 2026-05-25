<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Product;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(protected InvoiceService $invoices) {}

    public function index(Request $request)
    {
        $products = Product::query()
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $clients = Client::orderBy('name')->get(['id', 'name', 'phone']);

        return view('inventory.index', compact('products', 'clients'));
    }

    public function sell(Request $request)
    {
        $data = $request->validate([
            'client_id' => 'required|exists:clients,id',
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        try {
            $invoice = $this->invoices->createFromProducts((int) $data['client_id'], [
                ['product_id' => (int) $data['product_id'], 'quantity' => (int) $data['quantity']],
            ]);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('payments.show', $invoice)
            ->with('success', 'Product added to billing. Collect payment below.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:50|unique:products,sku',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'supplier' => 'nullable|string|max:255',
            'low_stock_threshold' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        Product::create($data);

        return back()->with('success', 'Product added.');
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:50|unique:products,sku,'.$product->id,
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'supplier' => 'nullable|string|max:255',
            'low_stock_threshold' => 'required|integer|min:0',
            'status' => 'required|in:active,inactive',
        ]);

        $product->update($data);

        return back()->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return back()->with('success', 'Product removed.');
    }
}
