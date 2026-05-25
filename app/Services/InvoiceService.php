<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\SalonSetting;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function createFromAppointment(Appointment $appointment): Invoice
    {
        return DB::transaction(function () use ($appointment) {
            $appointment->load(['client', 'services', 'products']);

            if ($appointment->services->isEmpty() && $appointment->products->isEmpty()) {
                throw new \InvalidArgumentException('Appointment has no services or products; cannot create invoice.');
            }

            $invoice = Invoice::create([
                'invoice_number' => $this->nextNumber(),
                'client_id' => $appointment->client_id,
                'appointment_id' => $appointment->id,
                'invoice_date' => now()->toDateString(),
                'status' => 'pending',
            ]);

            $subtotal = 0;

            foreach ($appointment->services as $service) {
                $serviceLine = (float) $service->price;
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'service',
                    'item_id' => $service->id,
                    'description' => $service->name,
                    'quantity' => 1,
                    'unit_price' => $serviceLine,
                    'line_total' => $serviceLine,
                ]);
                $subtotal += $serviceLine;
            }

            foreach ($appointment->products as $product) {
                $qty = (int) ($product->pivot->quantity ?? 1);
                $unitPrice = (float) $product->price;
                $lineTotal = $unitPrice * $qty;

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'product',
                    'item_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);
                $subtotal += $lineTotal;
                $product->decrement('quantity', $qty);
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'amount_due' => $subtotal,
            ]);

            return $invoice->fresh('items');
        });
    }

    /**
     * @param  array<int, array{product_id: int, quantity: int}>  $lines
     */
    public function createFromProducts(int $clientId, array $lines): Invoice
    {
        return DB::transaction(function () use ($clientId, $lines) {
            if ($lines === []) {
                throw new \InvalidArgumentException('No products selected.');
            }

            $invoice = Invoice::create([
                'invoice_number' => $this->nextNumber(),
                'client_id' => $clientId,
                'appointment_id' => null,
                'invoice_date' => now()->toDateString(),
                'status' => 'pending',
            ]);

            $subtotal = 0;

            foreach ($lines as $line) {
                $product = Product::query()->lockForUpdate()->findOrFail($line['product_id']);
                $qty = (int) $line['quantity'];

                if ($product->status !== 'active') {
                    throw new \InvalidArgumentException("{$product->name} is not available for sale.");
                }

                if ($qty < 1) {
                    throw new \InvalidArgumentException('Quantity must be at least 1.');
                }

                if ($product->quantity < $qty) {
                    throw new \InvalidArgumentException("Not enough stock for {$product->name} (available: {$product->quantity}).");
                }

                $unitPrice = (float) $product->price;
                $lineTotal = $unitPrice * $qty;

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'product',
                    'item_id' => $product->id,
                    'description' => $product->name,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ]);

                $product->decrement('quantity', $qty);
                $subtotal += $lineTotal;
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'amount_due' => $subtotal,
            ]);

            return $invoice->fresh(['items', 'client']);
        });
    }

    public function applyDiscount(Invoice $invoice, float $discountPercent): Invoice
    {
        return DB::transaction(function () use ($invoice, $discountPercent) {
            $subtotal = (float) $invoice->subtotal;
            $discountAmount = round($subtotal * ($discountPercent / 100), 2);
            $total = max(0, round($subtotal - $discountAmount, 2));
            $paid = (float) $invoice->amount_paid;
            $due = max(0, round($total - $paid, 2));

            $wasCompleted = $invoice->status === 'completed';

            $invoice->update([
                'discount' => $discountAmount,
                'total' => $total,
                'amount_due' => $due,
                'status' => $due <= 0 ? 'completed' : 'pending',
            ]);

            if ($due <= 0 && ! $wasCompleted) {
                $this->finalizeClientVisit($invoice->client);
            }

            return $invoice->fresh(['items', 'payments', 'client']);
        });
    }

    public function recordPayment(Invoice $invoice, float $amount, string $method, ?int $userId = null): Payment
    {
        return DB::transaction(function () use ($invoice, $amount, $method, $userId) {
            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'client_id' => $invoice->client_id,
                'amount' => $amount,
                'method' => $method,
                'paid_at' => now()->toDateString(),
                'recorded_by' => $userId,
            ]);

            $paid = $invoice->amount_paid + $amount;
            $due = max(0, $invoice->total - $paid);

            $invoice->update([
                'amount_paid' => $paid,
                'amount_due' => $due,
                'status' => $due <= 0 ? 'completed' : 'pending',
            ]);

            if ($due <= 0) {
                $this->finalizeClientVisit($invoice->client);
            }

            return $payment;
        });
    }

    protected function finalizeClientVisit(Client $client): void
    {
        $settings = SalonSetting::current();
        $client->update([
            'last_visit_at' => now()->toDateString(),
            'loyalty_points' => $client->loyalty_points + $settings->loyalty_points_per_visit,
        ]);
    }

    protected function nextNumber(): string
    {
        $maxSeq = Invoice::query()
            ->pluck('invoice_number')
            ->map(function (string $number) {
                return preg_match('/^INV-(\d+)$/', $number, $matches) ? (int) $matches[1] : 0;
            })
            ->max() ?? 0;

        return 'INV-'.str_pad((string) ($maxSeq + 1), 6, '0', STR_PAD_LEFT);
    }
}
