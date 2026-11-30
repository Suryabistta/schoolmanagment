<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        // AuditLog is not globally scoped (the console reads all schools), so filter explicitly.
        $logs = AuditLog::query()
            ->where('school_id', current_school()->id)
            ->with(['user:id,name', 'supportUser:id,name'])
            ->when($request->query('user'), fn ($q, $u) => $q->where('user_id', $u))
            // Prefix match "area." as a range ('/' sorts right after '.'): no LIKE escaping differences between MySQL and SQLite.
            ->when((string) $request->query('area'), fn ($q, $a) => $q->where('action', '>=', $a.'.')->where('action', '<', $a.'/'))
            ->latest('id')
            ->paginate(50)->withQueryString();

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'users' => User::orderBy('name')->pluck('name', 'id'),
            'areas' => AuditLog::where('school_id', current_school()->id)
                ->selectRaw("distinct substr(action, 1, instr(action, '.') - 1) as area")->pluck('area')->filter()->sort()->values(),
        ]);
    }
}
