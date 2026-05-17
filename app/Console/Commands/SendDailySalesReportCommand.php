<?php

namespace App\Console\Commands;

use App\Enums\OperationalLogStatus;
use App\Mail\DailySalesReportMail;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Services\OrderExportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendDailySalesReportCommand extends Command
{
    protected $signature = 'reports:send-daily-sales';

    protected $description = 'Generate and email the previous day sales report to administrators.';

    public function handle(OrderExportService $orderExportService): int
    {
        $startedAt = now();
        $task = ScheduledTask::create([
            'task_key' => 'daily_sales_report',
            'command_name' => $this->signature,
            'status' => OperationalLogStatus::Processing,
            'started_at' => $startedAt,
            'run_context' => [
                'generated_for' => $startedAt->copy()->subDay()->toDateString(),
            ],
        ]);

        try {
            $day = $startedAt->copy()->subDay()->toDateString();
            $filters = [
                'date_from' => $day,
                'date_to' => $day,
            ];

            $adminRecipientId = User::query()->where('role', 'admin')->value('id');

            $exportLog = $orderExportService->createLog(
                $adminRecipientId,
                OrderExportService::SCHEDULED_DAILY_SALES_REPORT,
                'csv',
                $filters,
                array_keys(OrderExportService::FINANCIAL_COLUMNS),
                $orderExportService->countFinancialSummaryRecords($filters),
                ['scheduled' => true]
            );
            $exportLog = $orderExportService->storeExport($exportLog);

            $summaryRows = $orderExportService->buildFinancialSummaryRows($filters);
            $summary = [
                'date_label' => $startedAt->copy()->subDay()->format('F j, Y'),
                'order_count' => (int) $summaryRows->sum(fn (array $row) => $row['order_count']),
                'gross_revenue' => number_format((float) $summaryRows->sum(fn (array $row) => (float) $row['gross_revenue']), 2, '.', ''),
                'shipping_total' => number_format((float) $summaryRows->sum(fn (array $row) => (float) $row['shipping_total']), 2, '.', ''),
            ];

            $admins = User::query()->where('role', 'admin')->get();
            foreach ($admins as $admin) {
                Mail::to($admin)->send(new DailySalesReportMail($summary, $exportLog));
            }

            $task->update([
                'status' => OperationalLogStatus::Completed,
                'exit_code' => self::SUCCESS,
                'duration_ms' => $startedAt->diffInMilliseconds(now()),
                'message' => "Daily sales report sent to {$admins->count()} administrator(s).",
                'status_payload' => [
                    'export_log_id' => $exportLog->id,
                    'recipient_count' => $admins->count(),
                ],
                'finished_at' => now(),
            ]);

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $task->update([
                'status' => OperationalLogStatus::Failed,
                'exit_code' => self::FAILURE,
                'duration_ms' => $startedAt->diffInMilliseconds(now()),
                'error_summary' => $throwable->getMessage(),
                'finished_at' => now(),
            ]);

            report($throwable);

            return self::FAILURE;
        }
    }
}
