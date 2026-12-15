<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        if ($request->filled('q')) {
            $term = '%'.$request->string('q')->trim().'%';
            $query->where(function ($q) use ($term): void {
                $q->where('email', 'like', $term)
                    ->orWhere('event', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('ip_address', 'like', $term)
                    ->orWhereHas('user', function ($uq) use ($term): void {
                        $uq->where('name', 'like', $term);
                    });
            });
        }

        if ($request->filled('category') && in_array($request->category, ['auth', 'security', 'profile', 'admin'], true)) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status') && in_array($request->status, ['success', 'failed', 'warning'], true)) {
            $query->where('status', $request->status);
        }

        $logs = $query->latest()->latest('id')->paginate(20)->withQueryString();

        $stats = [
            'total' => AuditLog::count(),
            'login_success' => AuditLog::where('event', 'login_success')->count(),
            'security_alerts' => AuditLog::whereIn('status', ['failed', 'warning'])->count(),
            'admin_actions' => AuditLog::where('category', 'admin')->count(),
        ];

        return view('admin.audit-logs.index', compact('logs', 'stats'));
    }
}
