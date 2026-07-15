<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use ApiResponse;

    /**
     * Display a summary of statistics for the dashboard.
     *
     * @return JsonResponse
     */
    public function summary(): JsonResponse
    {
        $today = now()->toDateString();

        // 1. Total order today
        $totalOrdersToday = Order::whereDate('created_at', $today)->count();

        // 2. Revenue today (actual cash collected today)
        $revenueToday = Payment::whereDate('created_at', $today)->sum('amount_paid');

        // 3. Orders not picked up yet (status: diterima, diproses, selesai)
        $pendingOrders = Order::whereIn('status', ['diterima', 'diproses', 'selesai'])->count();

        return $this->sendResponse([
            'total_orders_today' => $totalOrdersToday,
            'revenue_today' => (float) $revenueToday,
            'pending_orders' => $pendingOrders,
        ], 'Ringkasan dashboard berhasil diambil.');
    }

    /**
     * Display a list of the most popular laundry services.
     *
     * @return JsonResponse
     */
    public function topServices(): JsonResponse
    {
        $topServices = OrderItem::select('service_id', DB::raw('SUM(quantity) as total_qty'), DB::raw('COUNT(*) as order_count'))
            ->with('service')
            ->groupBy('service_id')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'service_id' => $item->service_id,
                    'service_name' => $item->service?->name ?? 'Layanan Terhapus',
                    'unit' => $item->service?->unit ?? '',
                    'total_quantity' => (float) $item->total_qty,
                    'order_count' => $item->order_count,
                ];
            });

        return $this->sendResponse($topServices, 'Daftar layanan terlaris berhasil diambil.');
    }
}
