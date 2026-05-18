<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Exports\RowsExport;
use App\Models\BookViewHistory;
use App\Models\ExportLog;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerDataPortabilityService
{
    public const PERSONAL_DATA_EXPORT = 'customer_personal_data_export';
    public const READING_HISTORY_EXPORT = 'customer_reading_history_export';

    public const READING_HISTORY_ACTIVITY_TYPES = [
        'viewed' => 'Viewed Books',
        'purchased' => 'Purchased Books',
        'reviewed' => 'Reviewed Books',
    ];

    public const READING_HISTORY_COLUMNS = [
        'activity_type' => 'Activity Type',
        'activity_at' => 'Activity Date',
        'book_title' => 'Book Title',
        'author' => 'Author',
        'isbn' => 'ISBN',
        'source_reference' => 'Reference',
        'details' => 'Details',
    ];

    public function __construct(
        private readonly AuditTrailService $auditTrailService
    ) {
    }

    public function normalizeReadingHistoryFilters(array $validated): array
    {
        return array_filter([
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
            'activity_types' => $validated['activity_types'] ?? array_keys(self::READING_HISTORY_ACTIVITY_TYPES),
        ], static fn ($value) => ! ($value === null || $value === ''));
    }

    public function countReadingHistoryRecords(User $user, array $filters): int
    {
        return $this->buildReadingHistoryRows($user, $filters)->count();
    }

    public function createLog(
        int $userId,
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
            'metadata' => $metadata,
        ]);
    }

    public function storePersonalDataExport(ExportLog $exportLog): ExportLog
    {
        $exportLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
        ]);

        $user = User::findOrFail($exportLog->user_id);
        $path = $this->buildStoragePath($exportLog);
        $payload = $this->buildPersonalDataPayload($user);

        Storage::disk('local')->put($path, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $exportLog->update([
            'status' => OperationalLogStatus::Completed,
            'output_path' => $path,
            'finished_at' => now(),
        ]);

        $this->auditTrailService->recordSystemEvent('customer_personal_data_export_completed', $exportLog, [
            'user_id' => $user->id,
        ], ['system', 'exports', 'customer'], $exportLog->id);

        return $exportLog->fresh();
    }

    public function storeReadingHistoryExport(ExportLog $exportLog): ExportLog
    {
        $exportLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
        ]);

        $user = User::findOrFail($exportLog->user_id);
        $path = $this->buildStoragePath($exportLog);
        $rows = $this->buildReadingHistoryRows($user, $exportLog->filters ?? []);
        $columns = $this->columnLabels($exportLog->selected_columns ?? []);

        if ($exportLog->file_format === 'pdf') {
            $pdf = Pdf::loadView('exports.orders.table-pdf', [
                'title' => 'Reading History Export',
                'rows' => $rows,
                'columns' => $columns,
                'generatedAt' => now(),
            ]);

            Storage::disk('local')->put($path, $pdf->output());
        } else {
            $writerType = $exportLog->file_format === 'csv'
                ? \Maatwebsite\Excel\Excel::CSV
                : \Maatwebsite\Excel\Excel::XLSX;

            Excel::store(
                new RowsExport([
                    array_values($columns),
                    ...$rows->map(fn (array $row) => array_values($row))->all(),
                ]),
                $path,
                'local',
                $writerType
            );
        }

        $exportLog->update([
            'status' => OperationalLogStatus::Completed,
            'output_path' => $path,
            'finished_at' => now(),
        ]);

        $this->auditTrailService->recordSystemEvent('customer_reading_history_export_completed', $exportLog, [
            'user_id' => $user->id,
            'record_count' => $rows->count(),
            'format' => $exportLog->file_format,
        ], ['system', 'exports', 'customer'], $exportLog->id);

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

    public function columnLabels(array $columns): array
    {
        $columns = $columns !== [] ? $columns : array_keys(self::READING_HISTORY_COLUMNS);

        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => self::READING_HISTORY_COLUMNS[$column]])
            ->all();
    }

    private function buildPersonalDataPayload(User $user): array
    {
        $user->loadMissing([
            'orders.orderItems.book',
            'reviews.book',
            'exportLogs',
            'bookViewHistories.book',
        ]);

        return [
            'generated_at' => now()->toIso8601String(),
            'user' => Arr::only($user->toArray(), [
                'id',
                'name',
                'email',
                'role',
                'email_verified_at',
                'created_at',
                'updated_at',
            ]),
            'orders' => $user->orders->map(function (Order $order) {
                return [
                    'id' => $order->id,
                    'reference_number' => $order->reference_number,
                    'status' => $order->status,
                    'total_amount' => $order->total_amount,
                    'item_count' => $order->item_count,
                    'shipping_address' => [
                        'street' => $order->street,
                        'baranggay' => $order->baranggay,
                        'city' => $order->city,
                        'province' => $order->province,
                        'postal_code' => $order->postal_code,
                    ],
                    'created_at' => optional($order->created_at)->toIso8601String(),
                    'items' => $order->orderItems->map(fn ($item) => [
                        'book_id' => $item->book_id,
                        'book_title' => $item->book?->title,
                        'quantity' => $item->quantity,
                        'unit_price' => $item->unit_price,
                    ])->values()->all(),
                ];
            })->values()->all(),
            'reviews' => $user->reviews->map(function (Review $review) {
                return [
                    'id' => $review->id,
                    'book_id' => $review->book_id,
                    'book_title' => $review->book?->title,
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'created_at' => optional($review->created_at)->toIso8601String(),
                ];
            })->values()->all(),
            'reading_history' => $this->buildReadingHistoryRows($user, [
                'activity_types' => array_keys(self::READING_HISTORY_ACTIVITY_TYPES),
            ])->values()->all(),
            'exports' => $user->exportLogs->map(fn (ExportLog $exportLog) => [
                'id' => $exportLog->id,
                'export_type' => $exportLog->export_type,
                'file_format' => $exportLog->file_format,
                'status' => $exportLog->status->value,
                'record_count' => $exportLog->record_count,
                'created_at' => optional($exportLog->created_at)->toIso8601String(),
                'downloaded_at' => optional($exportLog->downloaded_at)->toIso8601String(),
            ])->values()->all(),
        ];
    }

    private function buildReadingHistoryRows(User $user, array $filters): Collection
    {
        $activityTypes = $filters['activity_types'] ?? array_keys(self::READING_HISTORY_ACTIVITY_TYPES);
        $rows = collect();

        if (in_array('viewed', $activityTypes, true)) {
            $rows = $rows->concat(
                BookViewHistory::query()
                    ->with('book')
                    ->where('user_id', $user->id)
                    ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('viewed_at', '>=', $date))
                    ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('viewed_at', '<=', $date))
                    ->get()
                    ->map(fn (BookViewHistory $history) => [
                        'activity_type' => 'Viewed',
                        'activity_at' => optional($history->viewed_at)->format('Y-m-d H:i:s'),
                        'book_title' => $history->book?->title,
                        'author' => $history->book?->author,
                        'isbn' => $history->book?->isbn,
                        'source_reference' => 'BOOK-'.$history->book_id,
                        'details' => 'Opened book details page',
                    ])
            );
        }

        if (in_array('purchased', $activityTypes, true)) {
            $rows = $rows->concat(
                $user->orders()
                    ->with('orderItems.book')
                    ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                    ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
                    ->get()
                    ->flatMap(fn (Order $order) => $order->orderItems->map(fn ($item) => [
                        'activity_type' => 'Purchased',
                        'activity_at' => optional($order->created_at)->format('Y-m-d H:i:s'),
                        'book_title' => $item->book?->title,
                        'author' => $item->book?->author,
                        'isbn' => $item->book?->isbn,
                        'source_reference' => $order->reference_number,
                        'details' => 'Quantity: '.$item->quantity.' | Status: '.ucfirst($order->status),
                    ]))
            );
        }

        if (in_array('reviewed', $activityTypes, true)) {
            $rows = $rows->concat(
                $user->reviews()
                    ->with('book')
                    ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                    ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
                    ->get()
                    ->map(fn (Review $review) => [
                        'activity_type' => 'Reviewed',
                        'activity_at' => optional($review->created_at)->format('Y-m-d H:i:s'),
                        'book_title' => $review->book?->title,
                        'author' => $review->book?->author,
                        'isbn' => $review->book?->isbn,
                        'source_reference' => 'REVIEW-'.$review->id,
                        'details' => 'Rating: '.$review->rating.($review->comment ? ' | '.$review->comment : ''),
                    ])
            );
        }

        return $rows
            ->sortByDesc('activity_at')
            ->values();
    }

    private function buildStoragePath(ExportLog $exportLog): string
    {
        return match ($exportLog->export_type) {
            self::PERSONAL_DATA_EXPORT => sprintf(
                'exports/customer-data/%d/personal-data-export-%d.%s',
                $exportLog->user_id,
                $exportLog->id,
                $exportLog->file_format
            ),
            self::READING_HISTORY_EXPORT => sprintf(
                'exports/customer-data/%d/reading-history-export-%d.%s',
                $exportLog->user_id,
                $exportLog->id,
                $exportLog->file_format
            ),
            default => sprintf(
                'exports/customer-data/%d/export-%d.%s',
                $exportLog->user_id,
                $exportLog->id,
                $exportLog->file_format
            ),
        };
    }
}
