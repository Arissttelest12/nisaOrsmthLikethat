<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        if (!$user || !$user->aktif || (!$user->isAdmin() && !$user->isManajer())) {
            abort(403, 'Anda tidak memiliki hak akses ke modul Audit Trail.');
        }

        $query = AuditLog::with('user');

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->aksi);
        }

        if ($request->filled('model')) {
            $query->where('auditable_type', 'like', '%' . $request->model . '%');
        }

        $logs = $query->orderBy('id', 'desc')->paginate(20)->withQueryString();

        return view('audit-logs.index', compact('logs'));
    }
}
