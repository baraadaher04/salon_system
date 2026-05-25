<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    public function __construct(protected InvoiceService $invoiceService) {}

    public function index(Request $request)
    {
        $invoices = Invoice::with('client')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->search, function ($q, $s) {
                $q->whereHas('client', fn ($c) => $c->where('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%"));
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('payments.index', compact('invoices'));
    }

    public function show(Invoice $invoice)
    {
        $invoice->load(['client', 'items', 'payments.recorder', 'appointment.services']);

        $maxDiscountPercent = $this->maxDiscountPercentFor(auth()->user());
        $canApplyDiscount = auth()->user()->can('create payments')
            && $invoice->status !== 'completed'
            && (float) $invoice->subtotal > 0;

        return view('payments.show', compact('invoice', 'maxDiscountPercent', 'canApplyDiscount'));
    }

    public function applyDiscount(Request $request, Invoice $invoice)
    {
        if ($invoice->status === 'completed' || (float) $invoice->subtotal <= 0) {
            return back()->with('error', 'Discount cannot be applied to this invoice.');
        }

        $maxPercent = $this->maxDiscountPercentFor(auth()->user());

        $data = $request->validate([
            'discount_percent' => 'required|numeric|min:0|max:'.$maxPercent,
        ]);

        $percent = (float) $data['discount_percent'];

        if ($percent > $maxPercent) {
            throw ValidationException::withMessages([
                'discount_percent' => "Maximum discount for your role is {$maxPercent}%.",
            ]);
        }

        $this->invoiceService->applyDiscount($invoice, $percent);

        $message = $percent > 0
            ? "Discount of {$percent}% applied."
            : 'Discount removed.';

        return redirect()->route('payments.show', $invoice)->with('success', $message);
    }

    protected function maxDiscountPercentFor(User $user): float
    {
        if ($user->hasAnyRole(['owner', 'admin'])) {
            return 100;
        }

        return 10;
    }

    public function collect(Request $request, Invoice $invoice)
    {
        $data = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:'.$invoice->amount_due,
            'method' => 'required|in:cash,card,transfer,other',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $this->invoiceService->recordPayment(
            $invoice,
            (float) $data['amount'],
            $data['method'],
            auth()->id()
        );

        return redirect()->route('payments.show', $invoice)->with('success', 'Payment recorded.');
    }

    public function history()
    {
        $payments = Payment::with(['client', 'invoice'])->latest()->paginate(20);

        return view('payments.history', compact('payments'));
    }
}
