<?php

namespace App\Services;

use App\Mail\CriticalAuditAlertMail;
use App\Models\Audit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Mail;

class AuditTrailService
{
    public function record(
        string $event,
        Model|string|null $target = null,
        array $oldValues = [],
        array $newValues = [],
        array $metadata = [],
        array $tags = [],
        ?User $actor = null,
        mixed $targetId = null,
    ): Audit {
        [$auditableType, $auditableId] = $this->normalizeTarget($target, $targetId);
        $actor ??= request()->user();

        return Audit::query()->create([
            'user_type' => $actor ? $actor::class : null,
            'user_id' => $actor?->getKey(),
            'event' => $event,
            'auditable_type' => $auditableType,
            'auditable_id' => $auditableId,
            'old_values' => $this->sanitizeValues($oldValues),
            'new_values' => $this->sanitizeValues($newValues),
            'url' => request()?->fullUrl(),
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'tags' => $this->stringifyTags($event, $tags),
            'metadata' => $metadata,
        ]);
    }

    public function recordSystemEvent(
        string $event,
        Model|string|null $target = null,
        array $metadata = [],
        array $tags = [],
        mixed $targetId = null,
    ): Audit {
        return $this->record($event, $target, [], [], $metadata, array_merge(['system'], $tags), request()->user(), $targetId);
    }

    public function recordSettingsChange(array $oldValues, array $newValues, array $metadata = []): Audit
    {
        return $this->record('settings_changed', 'system_settings', $oldValues, $newValues, $metadata, ['system'], request()->user(), 0);
    }

    public function prepareForPersistence(Audit $audit): void
    {
        $audit->metadata = $this->buildMetadata($audit->metadata ?? []);
        $audit->old_values = $this->sanitizeValues($audit->old_values ?? []);
        $audit->new_values = $this->sanitizeValues($audit->new_values ?? []);
        $audit->tags = $this->stringifyTags($audit->event, $this->parseTags($audit->tags));
        $audit->checksum ??= $this->generateChecksum($audit->getAttributes());
    }

    public function handlePersisted(Audit $audit): void
    {
        if (! config('audit.alerts.enabled', true) || ! $this->isCritical($audit)) {
            return;
        }

        $recipients = User::query()->where('role', 'admin')->pluck('email')->filter()->unique()->values();

        if ($recipients->isEmpty()) {
            return;
        }

        Mail::to($recipients->all())->send(new CriticalAuditAlertMail($audit, $this->buildDiffRows($audit)));
    }

    public function buildMetadata(array $metadata = []): array
    {
        $request = request();

        $context = [
            'method' => $request?->method(),
            'route_name' => $request?->route()?->getName(),
            'url' => $request?->fullUrl(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
        ];

        return array_filter(array_merge($context, $metadata), static fn ($value) => $value !== null && $value !== '');
    }

    public function sanitizeValues(array $values): array
    {
        $excluded = config('audit.exclude', []);
        $placeholder = config('audit.redact_placeholder', '[REDACTED]');
        $sanitized = [];

        foreach ($values as $key => $value) {
            if (in_array((string) $key, $excluded, true)) {
                $sanitized[$key] = $placeholder;
                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeValues($value);
                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    public function buildAuditQuery(array $filters): Builder
    {
        return Audit::query()
            ->with('user')
            ->when($filters['user_id'] ?? null, fn (Builder $query, string|int $userId) => $query->where('user_id', $userId))
            ->when($filters['event'] ?? null, fn (Builder $query, string $event) => $query->where('event', $event))
            ->when($filters['auditable_type'] ?? null, fn (Builder $query, string $type) => $query->where('auditable_type', $type))
            ->when($filters['auditable_id'] ?? null, fn (Builder $query, string|int $id) => $query->where('auditable_id', $id))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->when(
                $filters['critical_only'] ?? false,
                fn (Builder $query) => $query->where(function (Builder $criticalQuery): void {
                    foreach (config('audit.critical_events', []) as $event) {
                        $criticalQuery->orWhere('event', $event);
                    }

                    $criticalQuery->orWhere('tags', 'like', '%critical%');
                })
            )
            ->latest('created_at');
    }

    public function buildDiffRows(Audit $audit): array
    {
        $oldValues = $this->sanitizeValues($audit->old_values ?? []);
        $newValues = $this->sanitizeValues($audit->new_values ?? []);
        $keys = collect(array_keys($oldValues + $newValues))->unique()->sort()->values();

        return $keys->map(function (string|int $key) use ($oldValues, $newValues): array {
            return [
                'field' => (string) $key,
                'old' => $this->stringifyValue($oldValues[$key] ?? null),
                'new' => $this->stringifyValue($newValues[$key] ?? null),
            ];
        })->all();
    }

    public function exportRows(Collection $audits): array
    {
        return $audits->map(function (Audit $audit): array {
            return [
                'id' => $audit->id,
                'event' => $audit->event,
                'user' => $audit->user?->email ?? 'system',
                'auditable_type' => class_basename((string) $audit->auditable_type),
                'auditable_id' => $audit->auditable_id,
                'old_values' => json_encode($this->sanitizeValues($audit->old_values ?? []), JSON_UNESCAPED_SLASHES),
                'new_values' => json_encode($this->sanitizeValues($audit->new_values ?? []), JSON_UNESCAPED_SLASHES),
                'metadata' => json_encode($this->sanitizeValues($audit->metadata ?? []), JSON_UNESCAPED_SLASHES),
                'ip_address' => $audit->ip_address,
                'url' => $audit->url,
                'created_at' => $audit->created_at?->toDateTimeString(),
                'checksum' => $audit->checksum,
            ];
        })->all();
    }

    public function generateChecksum(array $attributes): string
    {
        $payload = Arr::only($attributes, [
            'id',
            'user_type',
            'user_id',
            'event',
            'auditable_type',
            'auditable_id',
            'old_values',
            'new_values',
            'url',
            'ip_address',
            'user_agent',
            'tags',
            'metadata',
        ]);

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function verifyArchivePayload(array $rows, string $checksum): bool
    {
        return hash('sha256', json_encode($rows, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) === $checksum;
    }

    public function isCritical(Audit|string $audit): bool
    {
        $event = $audit instanceof Audit ? $audit->event : $audit;
        $tags = $audit instanceof Audit ? $this->parseTags($audit->tags) : [];

        return in_array($event, config('audit.critical_events', []), true)
            || in_array('critical', $tags, true);
    }

    private function normalizeTarget(Model|string|null $target, mixed $targetId): array
    {
        if ($target instanceof Model) {
            return [$target::class, $target->getKey()];
        }

        if (is_string($target) && $target !== '') {
            return [$target, $targetId];
        }

        return [null, $targetId];
    }

    private function parseTags(string|array|null $tags): array
    {
        if (is_array($tags)) {
            return array_values(array_filter(array_map('strval', $tags)));
        }

        if (! is_string($tags) || $tags === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $tags))));
    }

    private function stringifyTags(string $event, array $tags = []): ?string
    {
        $normalized = $this->parseTags($tags);

        if ($this->isCritical($event) && ! in_array('critical', $normalized, true)) {
            $normalized[] = 'critical';
        }

        return $normalized === [] ? null : implode(',', array_values(array_unique($normalized)));
    }

    private function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]';
        }

        return (string) $value;
    }
}
