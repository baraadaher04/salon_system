<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $today = now()->toDateString();

        $stats = [
            'today_appointments' => Appointment::whereDate('appointment_date', $today)->count(),
            'pending_appointments' => Appointment::whereDate('appointment_date', $today)
                ->whereIn('status', ['pending', 'confirmed'])->count(),
            'clients_total' => Client::count(),
            'revenue_today' => Payment::whereDate('paid_at', $today)->sum('amount'),
            'revenue_month' => Payment::whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)->sum('amount'),
            'pending_due' => Invoice::where('amount_due', '>', 0)->sum('amount_due'),
            'expenses_month' => Expense::whereMonth('expense_date', now()->month)
                ->whereYear('expense_date', now()->year)->sum('amount'),
            'low_stock' => Product::whereColumn('quantity', '<=', 'low_stock_threshold')->count(),
        ];

        $stats['profit_month'] = $stats['revenue_month'] - $stats['expenses_month'];

        $upcoming = Appointment::with(['client', 'employee', 'services'])
            ->whereDate('appointment_date', '>=', $today)
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->limit(8)
            ->get();

        $revenueChart = Payment::query()
            ->select(DB::raw('DATE(paid_at) as day'), DB::raw('SUM(amount) as total'))
            ->where('paid_at', '>=', now()->subDays(6)->toDateString())
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        $lowStockProducts = Product::whereColumn('quantity', '<=', 'low_stock_threshold')
            ->orderBy('quantity')
            ->limit(5)
            ->get();

        return view('dashboard', compact('stats', 'upcoming', 'revenueChart', 'lowStockProducts'));
    }
}
