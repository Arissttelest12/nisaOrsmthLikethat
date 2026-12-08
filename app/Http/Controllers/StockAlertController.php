<?php

namespace App\Http\Controllers;

use App\Models\StockAlert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class StockAlertController extends Controller
{
    public function resolve(Request $request, StockAlert $stockAlert): RedirectResponse
    {
        Gate::authorize('resolve', $stockAlert);

        if (! $stockAlert->sudah_ditangani) {
            $stockAlert->update([
                'sudah_ditangani' => true,
                'ditangani_oleh' => $request->user()->id,
                'waktu_ditangani' => Carbon::now(),
            ]);
        }

        return back()->with('success', 'Peringatan stok telah ditandai sebagai ditangani.');
    }
}
