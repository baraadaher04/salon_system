<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        $revenue = Payment::whereBetween('paid_at', [$from, $to])->sum('amount');
        $expenses = Expense::whereBetween('expense_date', [$from, $to])->sum('amount');

        $revenueByMethod = Payment::whereBetween('paid_at', [$from, $to])
            ->select('method', DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->get();

        $topServices = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('payments', 'payments.invoice_id', '=', 'invoices.id')
            ->where('invoice_items.item_type', 'service')
            ->whereBetween('payments.paid_at', [$from, $to])
            ->select('invoice_items.description', DB::raw('SUM(invoice_items.line_total) as total'))
            ->groupBy('invoice_items.description')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        return view('reports.index', compact(
            'from', 'to', 'revenue', 'expenses', 'revenueByMethod', 'topServices'
        ));
    }

    public function exportPdf(Request $request)
    {
        $from = $request->get('from', now()->startOfMonth()->toDateString());
        $to = $request->get('to', now()->toDateString());

        $revenue = Payment::whereBetween('paid_at', [$from, $to])->sum('amount');
        $expenses = Expense::whereBetween('expense_date', [$from, $to])->sum('amount');

        $pdf = Pdf::loadView('reports.pdf', compact('from', 'to', 'revenue', 'expenses'));

        return $pdf->download("bsms-report-{$from}-{$to}.pdf");
    }
}
