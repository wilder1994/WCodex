<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Reports\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __construct(private readonly AuditLogService $audit)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && ($user->isAdmin() || $user->isAuditor()), 403);

        $days = $this->audit->normalizeDays($request->query('days', 30));
        $module = $this->audit->normalizeModule($request->query('module'));

        return view('audit.index', [
            'logs' => $this->audit->paginate($days, $module),
            'days' => $days,
            'module' => $module,
            'modules' => $this->audit->modules(),
            'actionLabels' => trans('audit.actions'),
            'audit' => $this->audit,
        ]);
    }
}
