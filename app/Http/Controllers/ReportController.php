<?php

namespace App\Http\Controllers;

use App\Exports\SalesSummaryExport;
use App\Exports\StockStatusExport;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    protected function checkAccess(): void
    {
        $user = Auth::user();
        if (!$user || !$user->aktif || (!$user->isAdmin() && !$user->isManajer())) {
            abort(403, 'Akses modul analitik dan laporan dibatasi untuk Administrator dan Manajer.');
        }
    }

    public function index(Request $request): View
    {
        $this->checkAccess();

        $metrics = $this->reportService->getDashboardMetrics();
        $salesSummary = $this->reportService->getDailySalesSummary(30);
        $stockTrends = $this->reportService->getStockTrends(30);

        return view('reports.index', compact('metrics', 'salesSummary', 'stockTrends'));
    }

    public function exportStockExcel(): BinaryFileResponse
    {
        $this->checkAccess();

        $filename = 'Laporan-Stok-SiAbon-' . date('Y-m-d') . '.xlsx';
        return Excel::download(new StockStatusExport, $filename);
    }

    public function exportSalesExcel(): BinaryFileResponse
    {
        $this->checkAccess();

        $filename = 'Laporan-Penjualan-SiAbon-' . date('Y-m-d') . '.xlsx';
        return Excel::download(new SalesSummaryExport, $filename);
    }

    public function exportStockPdf()
    {
        $this->checkAccess();

        $rawMaterials = DB::table('v_status_stok_bahan_baku')->get();
        $products = DB::table('v_status_stok_produk')->get();
        $date = date('d F Y');

        $pdf = Pdf::loadView('reports.stock-pdf', compact('rawMaterials', 'products', 'date'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Laporan-Stok-SiAbon-" . date('Ymd') . ".pdf");
    }

    // ==========================================
    // JSON API ENDPOINTS FOR DATA ANALYST
    // ==========================================

    public function apiStockStatus(): JsonResponse
    {
        $this->checkAccess();

        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toIso8601String(),
            'data' => [
                'bahan_baku' => $this->reportService->getStockStatusBahanBaku(),
                'produk_jadi' => $this->reportService->getStockStatusProduk(),
            ]
        ]);
    }

    public function apiSalesSummary(Request $request): JsonResponse
    {
        $this->checkAccess();

        $days = (int) $request->get('days', 30);
        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toIso8601String(),
            'data' => $this->reportService->getDailySalesSummary($days),
        ]);
    }

    public function apiStockTrend(Request $request): JsonResponse
    {
        $this->checkAccess();

        $days = (int) $request->get('days', 30);
        return response()->json([
            'status' => 'success',
            'timestamp' => now()->toIso8601String(),
            'data' => $this->reportService->getStockTrends($days),
        ]);
    }
}
