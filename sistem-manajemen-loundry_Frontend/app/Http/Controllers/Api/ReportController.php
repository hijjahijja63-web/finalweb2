<?php

namespace App\Http\Controllers\Api;

use App\Exports\RevenueExport;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Traits\ApiResponse;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{
    use ApiResponse;

    /**
     * Get revenue report data.
     *
     * @param Request $request
     * @return array
     */
    private function generateReportData(Request $request): array
    {
        $dateFrom = $request->get('date_from', now()->subDays(30)->toDateString());
        $dateTo = $request->get('date_to', now()->toDateString());
        $groupBy = $request->get('group_by', 'daily');

        if ($groupBy === 'monthly') {
            // Group by month
            $payments = Payment::select(
                    DB::raw("DATE_FORMAT(created_at, '%Y-%m') as period"),
                    DB::raw('SUM(amount_paid) as total_revenue')
                )
                ->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo)
                ->groupBy('period')
                ->orderBy('period', 'asc')
                ->get()
                ->pluck('total_revenue', 'period');

            $orders = Order::select(
                    DB::raw("DATE_FORMAT(created_at, '%Y-%m') as period"),
                    DB::raw('COUNT(*) as total_orders')
                )
                ->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo)
                ->groupBy('period')
                ->orderBy('period', 'asc')
                ->get()
                ->pluck('total_orders', 'period');

            // Build monthly period range
            $start = new \DateTime($dateFrom);
            $start->modify('first day of this month');
            $end = new \DateTime($dateTo);
            $end->modify('first day of next month');
            $interval = new \DateInterval('P1M');
            $period = new \DatePeriod($start, $interval, $end);

            $reportData = [];
            $overallTotalRevenue = 0;
            $overallTotalOrders = 0;

            foreach ($period as $value) {
                $periodKey = $value->format('Y-m');
                $rev = (float) ($payments[$periodKey] ?? 0.00);
                $ordCount = (int) ($orders[$periodKey] ?? 0);

                $reportData[] = [
                    'date'         => $periodKey . '-01',
                    'period'       => $value->format('M Y'),
                    'total_orders' => $ordCount,
                    'revenue'      => $rev,
                ];

                $overallTotalRevenue += $rev;
                $overallTotalOrders  += $ordCount;
            }
        } else {
            // Daily grouping (default)
            $payments = Payment::select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('SUM(amount_paid) as total_revenue')
                )
                ->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo)
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get()
                ->pluck('total_revenue', 'date');

            $orders = Order::select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as total_orders')
                )
                ->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo)
                ->groupBy('date')
                ->orderBy('date', 'asc')
                ->get()
                ->pluck('total_orders', 'date');

            $reportData = [];
            $period = new \DatePeriod(
                new \DateTime($dateFrom),
                new \DateInterval('P1D'),
                (new \DateTime($dateTo))->modify('+1 day')
            );

            $overallTotalRevenue = 0;
            $overallTotalOrders  = 0;

            foreach ($period as $value) {
                $dateStr  = $value->format('Y-m-d');
                $rev      = (float) ($payments[$dateStr] ?? 0.00);
                $ordCount = (int) ($orders[$dateStr] ?? 0);

                $reportData[] = [
                    'date'         => $dateStr,
                    'total_orders' => $ordCount,
                    'revenue'      => $rev,
                ];

                $overallTotalRevenue += $rev;
                $overallTotalOrders  += $ordCount;
            }
        }

        return [
            'date_from'  => $dateFrom,
            'date_to'    => $dateTo,
            'group_by'   => $groupBy,
            'report_data' => $reportData,
            'summary'    => [
                'total_revenue' => $overallTotalRevenue,
                'total_orders'  => $overallTotalOrders,
            ]
        ];
    }


    /**
     * Display a summary of the revenue report.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function revenue(Request $request): JsonResponse
    {
        $report = $this->generateReportData($request);
        return $this->sendResponse($report, 'Laporan pendapatan berhasil dibuat.');
    }

    /**
     * Export revenue report to Excel.
     *
     * @param Request $request
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function exportExcel(Request $request)
    {
        $report = $this->generateReportData($request);
        $exportData = [];
        foreach ($report['report_data'] as $row) {
            $exportData[] = [
                $row['date'],
                $row['total_orders'],
                $row['revenue'],
            ];
        }

        return Excel::download(new RevenueExport($exportData), 'laporan-pendapatan.xlsx');
    }

    /**
     * Export revenue report to PDF.
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function exportPdf(Request $request)
    {
        $report = $this->generateReportData($request);
        
        $pdf = Pdf::loadView('reports.revenue_pdf', [
            'report_data' => $report['report_data'],
            'date_from' => $report['date_from'],
            'date_to' => $report['date_to'],
            'overall_total_revenue' => $report['summary']['total_revenue'],
            'overall_total_orders' => $report['summary']['total_orders'],
        ]);

        return $pdf->download('laporan-pendapatan.pdf');
    }
}
