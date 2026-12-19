<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\Reports\PaymentReportFilters;

class DashboardController extends Controller
{
    public function index()
    {
        $todayCollection = Payment::where('status', 'verified')->whereDate('paid_at', today())->sum('amount')
            - Payment::where('refund_status', 'refunded')->whereDate('refunded_at', today())->sum('refund_amount');
        $pendingPayments = Enrollment::whereIn('status', ['pending', 'approved'])
            ->where('is_paid', false)
            ->whereDoesntHave('payment', fn ($query) => $query->where('status', 'verified'))
            ->count();
        $month = PaymentReportFilters::fromArray([]);
        $monthlyPayments = Payment::where('status', 'verified')
            ->where('paid_at', '>=', $month->from->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s'))
            ->where('paid_at', '<', $month->until->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s'));
        $paidThisMonth = (clone $monthlyPayments)->count();
        $walkinPayments = (clone $monthlyPayments)->where('payment_method', 'walk_in')->count();
        $totalRevenue = Payment::where('status', 'verified')->sum('amount')
            - Payment::where('refund_status', 'refunded')->sum('refund_amount');
        $totalPaid = Payment::where('status', 'verified')->count();
        $totalTransactions = Payment::count();

        $recentPayments = Payment::with('enrollment.user', 'enrollment.program')
            ->latest()->limit(5)->get();

        return view('cashier.dashboard', compact(
            'todayCollection',
            'pendingPayments',
            'paidThisMonth',
            'walkinPayments',
            'totalRevenue',
            'totalPaid',
            'totalTransactions',
            'recentPayments'
        ));
    }
}
