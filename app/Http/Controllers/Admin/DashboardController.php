<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiRateLimit;
use App\Models\BackupMonitoring;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\Order;
use App\Models\Review;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Services\BackupExecutionService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index() {
        Gate::authorize('view-admin-dashboard');

        $data = [
            'totalUserCount' => $this->getTotalUsers(),
            'totalCategoryCount' => $this->getTotalCategories(),
            'totalBookCount' => $this->getTotalBooks(null),
            'totalOrderCount' => $this->getTotalOrders(null),
            'totalPendingOrders' => $this->getTotalOrders('pending'),
            'totalProcessingOrders' => $this->getTotalOrders('processing'),
            'totalShippedOrders' => $this->getTotalOrders('shipped'),
            'totalCompletedOrders' => $this->getTotalOrders('completed'),
            'totalCancelledOrders' => $this->getTotalOrders('cancelled'),
            'recentOrders' => $this->getRecentOrders(10),
            'recentReviews' => $this->getRecentReviews(10),
        ];

        return view('admin.dashboard', $data);
    }

    public function dataManagement()
    {
        Gate::authorize('view-admin-dashboard');

        $data = [
            'recentImportLogs' => $this->getRecentImportLogs(),
            'recentExportLogs' => $this->getRecentExportLogs(),
            'importStatusSummary' => $this->getImportStatusSummary(),
            'exportStatusSummary' => $this->getExportStatusSummary(),
            'latestBackupRun' => $this->getLatestBackupRun(),
            'latestSuccessfulBackup' => $this->getLatestSuccessfulBackup(),
            'latestMonitorRun' => $this->getLatestMonitorRun(),
            'recentFailedMaintenanceTasks' => $this->getRecentFailedMaintenanceTasks(),
            'recentAuditEvents' => $this->getRecentAuditEvents(),
            'criticalAuditCount' => $this->getCriticalAuditCount(),
            'apiUsageSummary' => $this->getApiUsageSummary(),
            'systemHealthSummary' => $this->getSystemHealthSummary(),
        ];

        return view('admin.data-management', $data);
    }

    public function runBackup(BackupExecutionService $backupExecutionService): RedirectResponse
    {
        Gate::authorize('view-admin-dashboard');

        $result = $backupExecutionService->runBackup(
            taskKey: 'manual_backup_run',
            commandName: 'admin.backups.run',
            backupType: 'manual',
            runContext: [
                'wrapped_command' => 'backup:run',
                'trigger' => 'admin_dashboard',
                'requested_at' => now()->toDateTimeString(),
            ],
            initiatedBy: request()->user()?->id,
            disableBackupNotifications: true,
        );

        if (($result['exit_code'] ?? 1) !== 0) {
            return redirect()
                ->route('admin.data-management.index')
                ->with('error', 'Manual backup failed: '.($result['error'] ?? 'Unknown error.'));
        }

        return redirect()
            ->route('admin.data-management.index')
            ->with('success', 'Manual backup completed successfully.');
    }

    public function getTotalUsers() {
        return User::where('role', 'customer')->count();
    }

    public function getTotalCategories() {
        return Category::count();
    }

    public function getTotalBooks(?String $category) {
        if(is_null($category)) {
            return Book::count();
        }

        $categoryId = Category::where('name', $category)->value('id');
        return Book::where('category_id', $categoryId)->count();
    }   

    public function getTotalOrders(?String $status) {
        if(is_null($status)) {
            return Order::count();
        }
        return Order::where('status', $status)->with('customer')->count();
    }

    public function getRecentOrders(int $count) {
        return Order::latest()->with('customer')->limit($count)->get();
    }

    public function getRecentReviews(int $count) {
        return Review::latest()->with(['customer', 'book'])->limit($count)->get();
    }

    public function getRecentImportLogs(int $count = 5): Collection
    {
        return ImportLog::query()
            ->with('user')
            ->latest()
            ->limit($count)
            ->get();
    }

    public function getRecentExportLogs(int $count = 5): Collection
    {
        return ExportLog::query()
            ->with('user')
            ->latest()
            ->limit($count)
            ->get();
    }

    public function getImportStatusSummary(): array
    {
        $total = ImportLog::query()->count();
        $completed = ImportLog::query()->where('status', 'completed')->count();
        $failed = ImportLog::query()->where('status', 'failed')->count();
        $processing = ImportLog::query()->whereIn('status', ['pending', 'processing'])->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'failed' => $failed,
            'processing' => $processing,
            'success_rate' => $this->calculateRate($completed, $total),
        ];
    }

    public function getExportStatusSummary(): array
    {
        $total = ExportLog::query()->count();
        $completed = ExportLog::query()->where('status', 'completed')->count();
        $failed = ExportLog::query()->where('status', 'failed')->count();
        $processing = ExportLog::query()->whereIn('status', ['pending', 'processing'])->count();

        return [
            'total' => $total,
            'completed' => $completed,
            'failed' => $failed,
            'processing' => $processing,
            'success_rate' => $this->calculateRate($completed, $total),
        ];
    }

    public function getLatestBackupRun(): ?BackupMonitoring
    {
        return BackupMonitoring::query()->latest('created_at')->first();
    }

    public function getLatestSuccessfulBackup(): ?BackupMonitoring
    {
        return BackupMonitoring::query()
            ->where('status', 'completed')
            ->latest('finished_at')
            ->first();
    }

    public function getLatestMonitorRun(): ?BackupMonitoring
    {
        return BackupMonitoring::query()
            ->where('backup_type', 'monitor')
            ->latest('created_at')
            ->first();
    }

    public function getRecentFailedMaintenanceTasks(int $count = 5)
    {
        return ScheduledTask::query()
            ->where('status', 'failed')
            ->latest('created_at')
            ->limit($count)
            ->get();
    }

    public function getRecentAuditEvents(int $count = 6)
    {
        return \App\Models\Audit::query()
            ->latest('created_at')
            ->limit($count)
            ->get();
    }

    public function getCriticalAuditCount(): int
    {
        return \App\Models\Audit::query()
            ->whereIn('event', ['deleted', 'restored'])
            ->count();
    }

    public function getApiUsageSummary(): array
    {
        $endpointBreakdown = ApiRateLimit::query()
            ->select('endpoint')
            ->selectRaw('SUM(hit_count) as total_hits')
            ->selectRaw('SUM(CASE WHEN throttled THEN hit_count ELSE 0 END) as throttled_hits')
            ->groupBy('endpoint')
            ->orderByDesc('total_hits')
            ->limit(5)
            ->get();

        return [
            'total_hits' => (int) ApiRateLimit::query()->sum('hit_count'),
            'total_rate_limit_hits' => (int) ApiRateLimit::query()
                ->selectRaw('COALESCE(SUM(CASE WHEN throttled THEN hit_count ELSE 0 END), 0) as total')
                ->value('total'),
            'tracked_endpoints' => ApiRateLimit::query()
                ->whereNotNull('endpoint')
                ->distinct('endpoint')
                ->count('endpoint'),
            'endpoint_breakdown' => $endpointBreakdown,
        ];
    }

    public function getSystemHealthSummary(): array
    {
        return [
            'database_size_bytes' => $this->getDatabaseSizeBytes(),
            'storage_usage_bytes' => $this->getDirectorySize(storage_path('app')),
            'queue_backlog' => $this->getQueueBacklogCount(),
            'failed_job_count' => $this->getFailedJobCount(),
            'failed_maintenance_count' => ScheduledTask::query()->where('status', 'failed')->count(),
        ];
    }

    protected function calculateRate(int $numerator, int $denominator): float
    {
        if ($denominator === 0) {
            return 0.0;
        }

        return round(($numerator / $denominator) * 100, 1);
    }

    protected function getDatabaseSizeBytes(): ?int
    {
        $driver = DB::getDriverName();

        return match ($driver) {
            'sqlite' => $this->getSqliteDatabaseSize(),
            'mysql', 'mariadb' => $this->getMysqlDatabaseSize(),
            'pgsql' => $this->getPostgresDatabaseSize(),
            default => null,
        };
    }

    protected function getSqliteDatabaseSize(): ?int
    {
        $databasePath = DB::connection()->getDatabaseName();

        if (! is_string($databasePath) || ! File::exists($databasePath)) {
            return null;
        }

        return File::size($databasePath);
    }

    protected function getMysqlDatabaseSize(): ?int
    {
        $databaseName = DB::connection()->getDatabaseName();

        if (! $databaseName) {
            return null;
        }

        $result = DB::selectOne(
            'SELECT SUM(data_length + index_length) AS size FROM information_schema.tables WHERE table_schema = ?',
            [$databaseName],
        );

        return isset($result->size) ? (int) $result->size : null;
    }

    protected function getPostgresDatabaseSize(): ?int
    {
        $result = DB::selectOne('SELECT pg_database_size(current_database()) AS size');

        return isset($result->size) ? (int) $result->size : null;
    }

    protected function getDirectorySize(string $directory): int
    {
        if (! File::exists($directory)) {
            return 0;
        }

        $size = 0;

        foreach (File::allFiles($directory) as $file) {
            $size += $file->getSize();
        }

        return $size;
    }

    protected function getQueueBacklogCount(): int
    {
        $queueConnection = config('queue.default');
        $table = config("queue.connections.{$queueConnection}.table", 'jobs');

        if (! $table || ! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->count();
    }

    protected function getFailedJobCount(): int
    {
        $table = config('queue.failed.table', 'failed_jobs');

        if (! $table || ! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)->count();
    }
}
