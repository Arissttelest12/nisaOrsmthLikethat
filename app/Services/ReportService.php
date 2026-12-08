<?php

namespace App\Services;

use App\Models\DailyStockSnapshot;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductStockMovement;
use App\Models\ProductVariant;
use App\Models\RawMaterial;
use App\Models\RawMaterialMovement;
use App\Models\StockAlert;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function getStockStatusBahanBaku(): array
    {
        return DB::table('v_status_stok_bahan_baku')->get()->toArray();
    }

    public function getStockStatusProduk(): array
    {
        return DB::table('v_status_stok_produk')->get()->toArray();
    }

    public function getDailySalesSummary(int $days = 30): array
    {
        $startDate = Carbon::today()->subDays($days)->format('Y-m-d');
        return DB::table('v_ringkasan_penjualan_harian')
            ->where('tanggal_order', '>=', $startDate)
            ->orderBy('tanggal_order', 'asc')
            ->get()
            ->toArray();
    }

    public function getStockTrends(int $days = 30): array
    {
        $startDate = Carbon::today()->subDays($days)->format('Y-m-d');
        return DailyStockSnapshot::with(['rawMaterial', 'productVariant'])
            ->where('snapshot_date', '>=', $startDate)
            ->orderBy('snapshot_date', 'asc')
            ->get()
            ->toArray();
    }

    public function getDashboardMetrics(): array
    {
        $firstDayOfMonth = Carbon::now()->startOfMonth()->format('Y-m-d');

        $totalSalesMonth = Order::where('status_order', '!=', 'dibatalkan')
            ->where('tanggal_order', '>=', $firstDayOfMonth)
            ->sum('total_harga');

        $totalOrdersMonth = Order::where('status_order', '!=', 'dibatalkan')
            ->where('tanggal_order', '>=', $firstDayOfMonth)
            ->count();

        $activeAlerts = StockAlert::with(['rawMaterial', 'productVariant', 'productionBatch'])
            ->where('sudah_ditangani', false)
            ->orderBy('waktu_alert', 'desc')
            ->get();

        $topProducts = OrderItem::select('product_variant_id', DB::raw('SUM(jumlah) as total_terjual'), DB::raw('SUM(subtotal) as total_omset'))
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status_order', '!=', 'dibatalkan')
            ->groupBy('product_variant_id')
            ->orderByDesc('total_terjual')
            ->with('productVariant.product')
            ->take(5)
            ->get();

        $recentRawMovements = RawMaterialMovement::with(['rawMaterial', 'user'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $recentProdMovements = ProductStockMovement::with(['productVariant.product', 'user'])
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        $pendingOrders = Order::whereDoesntHave('shipment')
            ->whereIn('status_order', ['baru', 'diverifikasi', 'diproses'])
            ->with(['customer', 'items'])
            ->orderBy('tanggal_order', 'asc')
            ->orderBy('id', 'asc')
            ->take(5)
            ->get();

        return [
            'total_sales_month' => $totalSalesMonth,
            'total_orders_month' => $totalOrdersMonth,
            'count_raw_materials' => RawMaterial::count(),
            'count_product_variants' => ProductVariant::count(),
            'active_alerts' => $activeAlerts,
            'pending_orders' => $pendingOrders,
            'pending_orders_count' => Order::whereDoesntHave('shipment')
                ->whereIn('status_order', ['baru', 'diverifikasi', 'diproses'])
                ->count(),
            'top_products' => $topProducts,
            'recent_raw_movements' => $recentRawMovements,
            'recent_prod_movements' => $recentProdMovements,
            'raw_materials_status' => DB::table('v_status_stok_bahan_baku')->get(),
            'products_status' => DB::table('v_status_stok_produk')->get(),
        ];
    }
}
