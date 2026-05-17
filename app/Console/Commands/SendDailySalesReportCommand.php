<?php

namespace App\Console\Commands;

use App\Mail\DailySalesReportMail;
use App\Models\User;
use App\Services\AdminTaskNotificationService;
use App\Services\OrderExportService;
use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendDailySalesReportCommand extends Command
{
    protected $signature = 'reports:send-daily-sales';

    protected $description = 'Generate and email the previous day sales report to administrators.';

    public function handle(
        OrderExportService $orderExportService,
        ScheduledTaskLogger $scheduledTaskLogger,
        AdminTaskNotificationService $notificationService,
    ): int
    {
        $startedAt = now();
        $task = $scheduledTaskLogger->startTask(
            taskKey: 'daily_sales_report',
            commandName: $this->signature,
            runContext: [
                'generated_for' => $startedAt->copy()->subDay()->toDateString(),
            ],
        );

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
            $notificationService->notifyScheduledReportQueued($exportLog);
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

            $scheduledTaskLogger->markSuccess(
                $task,
                "Daily sales report sent to {$admins->count()} administrator(s).",
                [
                    'export_log_id' => $exportLog->id,
                    'recipient_count' => $admins->count(),
                ],
                self::SUCCESS
            );

            $notificationService->notifyScheduledReportCompleted($exportLog, $admins->count());

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Daily sales report failed.',
                [],
                self::FAILURE
            );

            $notificationService->notifyScheduledReportFailed($exportLog ?? null, $task->fresh(), $throwable);

            report($throwable);

            return self::FAILURE;
        }
    }
}
