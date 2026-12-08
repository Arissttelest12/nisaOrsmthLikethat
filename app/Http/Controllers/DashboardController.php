<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public function index(Request $request): View
    {
        $metrics = $this->reportService->getDashboardMetrics();
        $salesSummary = $this->reportService->getDailySalesSummary(30);

        $salesChartData = [
            'labels' => collect($salesSummary)->map(
                fn ($row) => Carbon::parse($row->tanggal_order)->translatedFormat('d M Y')
            )->values()->all(),
            'totals' => collect($salesSummary)->map(
                fn ($row) => (float) $row->total_penjualan
            )->values()->all(),
        ];

        return view('dashboard', compact('metrics', 'salesChartData'));
    }
}
