<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Exports\RowsExport;
use App\Models\ExportLog;
use App\Models\Order;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderExportService
{
    public function __construct(
        private readonly AuditTrailService $auditTrailService,
        private readonly AdminTaskNotificationService $notificationService
    ) {
    }

    public const LARGE_EXPORT_THRESHOLD = 1000;

    public const SHIPPING_FEE = 150.00;

    public const ADMIN_ORDER_EXPORT = 'admin_order_export';
    public const CUSTOMER_ORDER_INVOICE = 'customer_order_invoice';
    public const CUSTOMER_ORDER_HISTORY_EXPORT = 'customer_order_history_export';
    public const FINANCIAL_REVENUE_SUMMARY = 'financial_revenue_summary';
    public const SCHEDULED_DAILY_SALES_REPORT = 'scheduled_daily_sales_report';

    public const ADMIN_ORDER_COLUMNS = [
        'reference_number' => 'Reference Number',
        'customer_name' => 'Customer Name',
        'customer_email' => 'Customer Email',
        'status' => 'Status',
        'item_count' => 'Items',
        'subtotal' => 'Subtotal',
        'shipping_fee' => 'Shipping Fee',
        'total_amount' => 'Grand Total',
        'created_at' => 'Order Date',
    ];

    public const CUSTOMER_HISTORY_COLUMNS = [
        'reference_number' => 'Reference Number',
        'status' => 'Status',
        'item_count' => 'Items',
        'subtotal' => 'Subtotal',
        'shipping_fee' => 'Shipping Fee',
        'total_amount' => 'Grand Total',
        'created_at' => 'Order Date',
    ];

    public const FINANCIAL_COLUMNS = [
        'order_date' => 'Date',
        'order_count' => 'Completed Orders',
        'gross_revenue' => 'Gross Revenue',
        'shipping_total' => 'Shipping Total',
        'average_order_value' => 'Average Order Value',
    ];

    public function normalizeAdminOrderFilters(array $validated): array
    {
        return array_filter([
            'status' => $validated['status'] ?? null,
            'customer_id' => $validated['customer_id'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ], static fn ($value) => ! ($value === null || $value === ''));
    }

    public function normalizeCustomerHistoryFilters(array $validated): array
    {
        return array_filter([
            'status' => $validated['status'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ], static fn ($value) => ! ($value === null || $value === ''));
    }

    public function normalizeFinancialFilters(array $validated): array
    {
        return [
            'date_from' => $validated['date_from'],
            'date_to' => $validated['date_to'],
        ];
    }

    public function normalizeColumns(array $columns, array $availableColumns): array
    {
        $keys = array_keys($availableColumns);
        $normalized = array_values(array_unique(array_values(array_intersect($columns, $keys))));

        return $normalized !== [] ? $normalized : $keys;
    }

    public function buildAdminOrderQuery(array $filters): Builder
    {
        $query = Order::query()->with(['customer', 'orderItems']);

        return $this->applyOrderFilters($query, $filters)->orderBy('id');
    }

    public function buildCustomerOrderHistoryQuery(User $user, array $filters): Builder
    {
        $query = Order::query()
            ->with(['orderItems'])
            ->where('customer_id', $user->id);

        return $this->applyOrderFilters($query, $filters)->orderBy('id');
    }

    public function buildFinancialSummaryRows(array $filters): Collection
    {
        return Order::query()
            ->where('status', 'completed')
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->selectRaw('DATE(created_at) as order_date')
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('SUM(total_amount) as gross_revenue')
            ->selectRaw('COUNT(*) * '.self::SHIPPING_FEE.' as shipping_total')
            ->selectRaw('AVG(total_amount) as average_order_value')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('order_date')
            ->get()
            ->map(fn ($row) => [
                'order_date' => $row->order_date,
                'order_count' => (int) $row->order_count,
                'gross_revenue' => $this->formatMoney((float) $row->gross_revenue),
                'shipping_total' => $this->formatMoney((float) $row->shipping_total),
                'average_order_value' => $this->formatMoney((float) $row->average_order_value),
            ]);
    }

    public function countAdminOrderRecords(array $filters): int
    {
        return $this->buildAdminOrderQuery($filters)->count();
    }

    public function countCustomerHistoryRecords(User $user, array $filters): int
    {
        return $this->buildCustomerOrderHistoryQuery($user, $filters)->count();
    }

    public function countFinancialSummaryRecords(array $filters): int
    {
        return $this->buildFinancialSummaryRows($filters)->count();
    }

    public function createLog(
        ?int $userId,
        string $exportType,
        string $format,
        array $filters,
        array $columns,
        int $recordCount,
        array $metadata = []
    ): ExportLog {
        return ExportLog::create([
            'user_id' => $userId,
            'export_type' => $exportType,
            'file_format' => $format,
            'filters' => $filters,
            'selected_columns' => $columns,
            'status' => OperationalLogStatus::Pending,
            'record_count' => $recordCount,
            'storage_disk' => 'local',
            'metadata' => array_merge([
                'threshold' => self::LARGE_EXPORT_THRESHOLD,
            ], $metadata),
            'queued_at' => $recordCount > self::LARGE_EXPORT_THRESHOLD ? now() : null,
        ]);
    }

    public function storeExport(ExportLog $exportLog): ExportLog
    {
        $exportLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
        ]);

        $path = $this->buildStoragePath($exportLog);
        $title = $this->titleForExportType($exportLog->export_type);

        if (in_array($exportLog->export_type, [self::FINANCIAL_REVENUE_SUMMARY, self::SCHEDULED_DAILY_SALES_REPORT], true)) {
            $rows = $this->buildFinancialSummaryRows($exportLog->filters ?? []);
            $columns = $this->columnLabels($exportLog->selected_columns ?? [], self::FINANCIAL_COLUMNS);
            $this->storeRowsExport($exportLog, $path, $title, $rows, $columns);
        } elseif ($exportLog->export_type === self::ADMIN_ORDER_EXPORT) {
            $columns = $this->columnLabels($exportLog->selected_columns ?? [], self::ADMIN_ORDER_COLUMNS);
            $rows = $this->buildAdminOrderQuery($exportLog->filters ?? [])
                ->get()
                ->map(fn (Order $order) => $this->mapOrder($order, array_keys($columns)));
            $this->storeRowsExport($exportLog, $path, $title, $rows, $columns);
        } elseif ($exportLog->export_type === self::CUSTOMER_ORDER_HISTORY_EXPORT) {
            $columns = $this->columnLabels($exportLog->selected_columns ?? [], self::CUSTOMER_HISTORY_COLUMNS);
            $user = User::findOrFail($exportLog->user_id);
            $rows = $this->buildCustomerOrderHistoryQuery($user, $exportLog->filters ?? [])
                ->get()
                ->map(fn (Order $order) => $this->mapOrder($order, array_keys($columns)));
            $this->storeRowsExport($exportLog, $path, $title, $rows, $columns);
        } else {
            throw new \RuntimeException("Unsupported export type [{$exportLog->export_type}].");
        }

        $exportLog->update([
            'status' => OperationalLogStatus::Completed,
            'output_path' => $path,
            'finished_at' => now(),
        ]);

        $exportLog = $exportLog->fresh();

        if ($this->shouldNotifyAdminsForExport($exportLog)) {
            $this->notificationService->notifyExportCompleted($exportLog);
        }

        $this->auditTrailService->recordSystemEvent('order_export_completed', $exportLog, [
            'export_type' => $exportLog->export_type,
            'record_count' => $exportLog->record_count,
            'format' => $exportLog->file_format,
        ], ['system', 'exports'], $exportLog->id);

        return $exportLog;
    }

    public function storeInvoice(Order $order, User $user): ExportLog
    {
        $exportLog = $this->createLog(
            $user->id,
            self::CUSTOMER_ORDER_INVOICE,
            'pdf',
            ['order_id' => $order->id],
            [],
            1,
            ['reference_number' => $order->reference_number]
        );

        $exportLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
        ]);

        $path = $this->buildStoragePath($exportLog);
        $order->loadMissing(['customer', 'orderItems.book']);
        $totals = $this->invoiceTotals($order);

        $pdf = Pdf::loadView('exports.orders.invoice-pdf', [
            'order' => $order,
            'totals' => $totals,
            'generatedAt' => now(),
        ]);

        Storage::disk('local')->put($path, $pdf->output());

        $exportLog->update([
            'status' => OperationalLogStatus::Completed,
            'output_path' => $path,
            'finished_at' => now(),
        ]);

        $this->auditTrailService->recordSystemEvent('invoice_export_completed', $exportLog, [
            'order_id' => $order->id,
            'reference_number' => $order->reference_number,
        ], ['system', 'exports'], $exportLog->id);

        return $exportLog->fresh();
    }

    public function downloadResponse(ExportLog $exportLog): BinaryFileResponse
    {
        $path = $exportLog->output_path;
        abort_unless($path && Storage::disk($exportLog->storage_disk)->exists($path), 404);

        $exportLog->update([
            'downloaded_at' => now(),
        ]);

        return response()->download(
            Storage::disk($exportLog->storage_disk)->path($path),
            basename($path)
        );
    }

    public function markAsFailed(ExportLog $exportLog, string $message): void
    {
        $metadata = $exportLog->metadata ?? [];
        $metadata['error'] = $message;

        $exportLog->update([
            'status' => OperationalLogStatus::Failed,
            'finished_at' => now(),
            'metadata' => $metadata,
        ]);

        $exportLog = $exportLog->fresh();

        if ($this->shouldNotifyAdminsForExport($exportLog)) {
            $this->notificationService->notifyExportFailed($exportLog, $message);
        }

        $this->auditTrailService->recordSystemEvent('order_export_failed', $exportLog, [
            'export_type' => $exportLog->export_type,
            'record_count' => $exportLog->record_count,
            'error' => $message,
        ], ['system', 'exports'], $exportLog->id);
    }

    public function columnLabels(array $columns, array $availableColumns): array
    {
        $columns = $this->normalizeColumns($columns, $availableColumns);

        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => $availableColumns[$column]])
            ->all();
    }

    public function invoiceTotals(Order $order): array
    {
        $subtotal = (float) $order->orderItems->sum(fn ($item) => $item->unit_price * $item->quantity);
        $shippingFee = $subtotal > 0 ? self::SHIPPING_FEE : 0.0;

        return [
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal + $shippingFee,
        ];
    }

    private function applyOrderFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $builder, string $status) => $builder->where('status', $status))
            ->when($filters['customer_id'] ?? null, fn (Builder $builder, int|string $customerId) => $builder->where('customer_id', $customerId))
            ->when($filters['date_from'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $builder, string $date) => $builder->whereDate('created_at', '<=', $date));
    }

    private function mapOrder(Order $order, array $columns): array
    {
        $order->loadMissing(['customer', 'orderItems']);
        $subtotal = (float) $order->orderItems->sum(fn ($item) => $item->unit_price * $item->quantity);
        $shippingFee = $subtotal > 0 ? self::SHIPPING_FEE : 0.0;

        $columnMap = [
            'reference_number' => $order->reference_number,
            'customer_name' => $order->customer?->name,
            'customer_email' => $order->customer?->email,
            'status' => ucfirst($order->status),
            'item_count' => $order->item_count,
            'subtotal' => $this->formatMoney($subtotal),
            'shipping_fee' => $this->formatMoney($shippingFee),
            'total_amount' => $this->formatMoney((float) $order->total_amount),
            'created_at' => $order->created_at?->format('Y-m-d H:i:s'),
        ];

        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => $columnMap[$column] ?? null])
            ->all();
    }

    private function storeRowsExport(
        ExportLog $exportLog,
        string $path,
        string $title,
        Collection $rows,
        array $columns
    ): void {
        if ($exportLog->file_format === 'pdf') {
            $pdf = Pdf::loadView('exports.orders.table-pdf', [
                'title' => $title,
                'rows' => $rows,
                'columns' => $columns,
                'generatedAt' => now(),
            ])->setPaper('a4', $this->pdfOrientationForExport($exportLog));

            Storage::disk('local')->put($path, $pdf->output());

            return;
        }

        $writerType = $exportLog->file_format === 'csv'
            ? \Maatwebsite\Excel\Excel::CSV
            : \Maatwebsite\Excel\Excel::XLSX;

        $dataRows = $rows
            ->map(fn (array $row) => array_values($row))
            ->values()
            ->all();

        Excel::store(
            new RowsExport([
                array_values($columns),
                ...$dataRows,
            ]),
            $path,
            'local',
            $writerType
        );
    }

    private function buildStoragePath(ExportLog $exportLog): string
    {
        $baseDirectory = match ($exportLog->export_type) {
            self::ADMIN_ORDER_EXPORT => 'orders/admin',
            self::CUSTOMER_ORDER_INVOICE => 'orders/customer/invoices',
            self::CUSTOMER_ORDER_HISTORY_EXPORT => 'orders/customer/history',
            self::FINANCIAL_REVENUE_SUMMARY => 'reports/financial',
            self::SCHEDULED_DAILY_SALES_REPORT => 'reports/scheduled',
            default => 'exports/orders',
        };

        return sprintf(
            'exports/%s/%d/export-%d.%s',
            $baseDirectory,
            $exportLog->user_id ?? 0,
            $exportLog->id,
            $exportLog->file_format
        );
    }

    private function titleForExportType(string $exportType): string
    {
        return match ($exportType) {
            self::ADMIN_ORDER_EXPORT => 'Admin Order Export',
            self::CUSTOMER_ORDER_HISTORY_EXPORT => 'Customer Order History Export',
            self::FINANCIAL_REVENUE_SUMMARY => 'Revenue Summary Export',
            self::SCHEDULED_DAILY_SALES_REPORT => 'Daily Sales Report',
            default => 'Order Export',
        };
    }

    private function formatMoney(float $value): string
    {
        return number_format($value, 2, '.', '');
    }

    private function pdfOrientationForExport(ExportLog $exportLog): string
    {
        return in_array($exportLog->export_type, [
            self::ADMIN_ORDER_EXPORT,
            self::CUSTOMER_ORDER_HISTORY_EXPORT,
        ], true) ? 'landscape' : 'portrait';
    }

    private function shouldNotifyAdminsForExport(ExportLog $exportLog): bool
    {
        return in_array($exportLog->export_type, [
            self::ADMIN_ORDER_EXPORT,
            self::FINANCIAL_REVENUE_SUMMARY,
        ], true);
    }
}
