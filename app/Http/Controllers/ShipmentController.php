<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientStockException;
use App\Http\Requests\StoreShipmentRequest;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\ShipmentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Shipment::class);

        $query = Shipment::with(['order.customer', 'user']);

        if ($request->filled('status')) {
            $query->where('status_pengiriman', $request->status);
        }

        if ($request->filled('q')) {
            $query->where(function ($q) use ($request) {
                $q->where('no_surat_jalan', 'like', '%' . $request->q . '%')
                  ->orWhere('kurir', 'like', '%' . $request->q . '%')
                  ->orWhereHas('order', function ($oq) use ($request) {
                      $oq->where('kode_order', 'like', '%' . $request->q . '%');
                  });
            });
        }

        $shipments = $query->orderBy('id', 'desc')->paginate(10)->withQueryString();

        // Orders ready for shipment
        $pendingOrders = Order::whereDoesntHave('shipment')
            ->whereIn('status_order', ['baru', 'diverifikasi', 'diproses'])
            ->with(['customer', 'items.productVariant'])
            ->orderBy('id', 'desc')
            ->get();

        return view('shipments.index', compact('shipments', 'pendingOrders'));
    }

    public function create(Order $order): View|RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        if ($order->shipment()->exists()) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Pesanan ini sudah memiliki Surat Jalan pengiriman.');
        }

        if (! in_array($order->status_order, ['baru', 'diverifikasi', 'diproses'], true)) {
            return redirect()->route('orders.show', $order)
                ->with('error', 'Surat jalan hanya dapat dibuat untuk pesanan berstatus baru, diverifikasi, atau diproses.');
        }

        $order->load(['customer', 'items.productVariant.product']);

        return view('shipments.create', compact('order'));
    }

    public function store(StoreShipmentRequest $request, Order $order): RedirectResponse
    {
        Gate::authorize('create', Shipment::class);

        try {
            $shipment = $this->shipmentService->createShipment($order, $request->validated(), $request->user());

            return redirect()->route('shipments.show', $shipment)
                ->with('success', "Surat Jalan [{$shipment->no_surat_jalan}] berhasil diterbitkan.");
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Terjadi kendala saat menerbitkan Surat Jalan.');
        }
    }

    public function show(Shipment $shipment): View
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['order.customer', 'order.items.productVariant.product', 'user']);

        return view('shipments.show', compact('shipment'));
    }

    public function confirm(Shipment $shipment, Request $request): RedirectResponse
    {
        Gate::authorize('update', $shipment);

        try {
            $this->shipmentService->confirmDelivered($shipment, $request->user());

            return redirect()->route('shipments.show', $shipment)
                ->with('success', "Pengiriman telah dikonfirmasi 'Diterima'. Stok produk jadi telah resmi dipotong dan pesanan selesai.");
        } catch (InsufficientStockException | \DomainException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Terjadi kendala saat memproses konfirmasi penerimaan pengiriman.');
        }
    }

    public function printPdf(Shipment $shipment): Response
    {
        Gate::authorize('view', $shipment);

        $shipment->load(['order.customer', 'order.items.productVariant.product', 'user']);

        $pdf = Pdf::loadView('shipments.pdf', compact('shipment'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Surat-Jalan-{$shipment->no_surat_jalan}.pdf");
    }
}
