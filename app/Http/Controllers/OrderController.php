<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $query = Order::with(['customer', 'user', 'items.productVariant', 'shipment']);

        if ($request->filled('status')) {
            $query->where('status_order', $request->status);
        }

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('kode_order', 'like', '%' . $request->q . '%')
                  ->orWhereHas('customer', function ($cq) use ($request) {
                      $cq->where('nama_pelanggan', 'like', '%' . $request->q . '%');
                  });
            });
        }

        $orders = $query->orderBy('tanggal_order', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('orders.index', compact('orders'));
    }

    public function create(): View
    {
        Gate::authorize('create', Order::class);

        $customers = Customer::orderBy('nama_pelanggan')->get();
        $variants = ProductVariant::with('product')
            ->withSum(['orderItems as reserved_qty' => function ($q) {
                $q->whereHas('order', fn ($oq) => $oq->whereNotIn('status_order', ['selesai', 'dibatalkan']));
            }], 'jumlah')
            ->where('stok_saat_ini', '>', 0)
            ->orderBy('sku')
            ->get();

        return view('orders.create', compact('customers', 'variants'));
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        Gate::authorize('create', Order::class);

        try {
            $order = $this->orderService->createOrder($request->validated(), $request->user());

            return redirect()->route('orders.show', $order)
                ->with('success', "Pesanan [{$order->kode_order}] berhasil dibuat. Stok fisik produk belum dipotong sampai barang dikonfirmasi terkirim.");
        } catch (InsufficientStockException | \DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Terjadi kendala saat memproses pesanan. Silakan coba lagi.');
        }
    }

    public function show(Order $order): View
    {
        Gate::authorize('view', $order);

        $order->load(['customer', 'user', 'items.productVariant.product', 'shipment.user']);

        return view('orders.show', compact('order'));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        $request->validate(['alasan' => 'nullable|string|max:255']);

        try {
            $this->orderService->cancelOrder($order, $request->alasan);

            return redirect()->route('orders.show', $order)
                ->with('success', "Pesanan [{$order->kode_order}] berhasil dibatalkan. Tidak ada perubahan pada stok fisik.");
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kendala saat membatalkan pesanan.');
        }
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('update', $order);

        $request->validate(['status' => 'required|in:baru,diverifikasi,diproses']);

        try {
            $this->orderService->updateStatus($order, $request->status);

            return redirect()->route('orders.show', $order)
                ->with('success', "Status pesanan berhasil diperbarui menjadi {$request->status}.");
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kendala saat memperbarui status pesanan.');
        }
    }
}
