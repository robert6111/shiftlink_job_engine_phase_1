<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The append-only audit trail. Only administrators reach this screen; workers
 * and employers never can.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::query()
            ->with('user')
            ->when($request->input('action'), fn ($q, $a) => $q->where('action', $a))
            ->when($request->input('actor'), fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->input('entity'), fn ($q, $e) => $q->where('entity_type', 'like', "%{$e}"))
            ->when($request->input('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->input('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->input('q'), fn ($q, $term) => $q->where('summary', 'like', "%{$term}%"))
            ->latest('created_at');

        return view('admin.audit.index', [
            'entries' => $query->paginate(config('shiftlink.pagination.tables'))->withQueryString(),
            'filters' => $request->only(['action', 'actor', 'entity', 'from', 'to', 'q']),
            'actions' => AuditLog::select('action')->distinct()->orderBy('action')->pluck('action'),
            'entities' => AuditLog::select('entity_type')->whereNotNull('entity_type')
                ->distinct()->pluck('entity_type')
                ->mapWithKeys(fn ($t) => [$t => class_basename($t)]),
            'actors' => User::whereIn('id', AuditLog::select('user_id')->whereNotNull('user_id')->distinct())
                ->orderBy('name')->get(['id', 'name', 'role']),
            'total' => AuditLog::count(),
        ]);
    }
}
