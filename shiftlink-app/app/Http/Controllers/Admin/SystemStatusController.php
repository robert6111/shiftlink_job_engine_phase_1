<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\System\SystemHealth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SystemStatusController extends Controller
{
    public function __construct(private readonly SystemHealth $health) {}

    public function index(): View
    {
        $checks = $this->health->checks();

        return view('admin.status', [
            'checks' => $checks,
            'summary' => [
                'operational' => collect($checks)->where('status', SystemHealth::OPERATIONAL)->count(),
                'degraded' => collect($checks)->where('status', SystemHealth::DEGRADED)->count(),
                'down' => collect($checks)->where('status', SystemHealth::DOWN)->count(),
                'not_configured' => collect($checks)->where('status', SystemHealth::NOT_CONFIGURED)->count(),
            ],
            'jobs' => [
                'pending' => $this->safeCount('jobs'),
                'failed' => $this->safeCount('failed_jobs'),
            ],
            'recentFailures' => $this->recentFailures(),
            'environment' => [
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'Environment' => app()->environment(),
                'Timezone' => config('app.timezone'),
                'Queue connection' => config('queue.default'),
                'Cache store' => config('cache.default'),
                'Session driver' => config('session.driver'),
                'Filesystem disk' => config('filesystems.default'),
            ],
        ]);
    }

    private function safeCount(string $table): ?int
    {
        try {
            return DB::table($table)->count();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function recentFailures()
    {
        try {
            return DB::table('failed_jobs')->latest('failed_at')->limit(10)->get();
        } catch (\Throwable $e) {
            return collect();
        }
    }
}
