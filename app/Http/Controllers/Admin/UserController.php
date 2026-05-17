<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\User;
use App\Services\UserExportService;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', 'in:customer,admin'],
            'verification_status' => ['nullable', 'in:verified,unverified'],
        ]);

        $users = User::query()
            ->when(
                $validated['search'] ?? null,
                fn ($query, string $search) => $query->where(function ($builder) use ($search) {
                    $builder
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
            )
            ->when($validated['role'] ?? null, fn ($query, string $role) => $query->where('role', $role))
            ->when(
                $validated['verification_status'] ?? null,
                fn ($query, string $status) => $status === 'verified'
                    ? $query->whereNotNull('email_verified_at')
                    : $query->whereNull('email_verified_at')
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $recentImportLogs = ImportLog::query()
            ->where('metadata->import_type', 'users')
            ->latest()
            ->limit(5)
            ->get();

        $recentExportLogs = ExportLog::query()
            ->where('export_type', 'users')
            ->latest()
            ->limit(5)
            ->get();

        return view('admin.users.index', [
            'users' => $users,
            'validated' => $validated,
            'recentImportLogs' => $recentImportLogs,
            'recentExportLogs' => $recentExportLogs,
            'exportableColumns' => UserExportService::AVAILABLE_COLUMNS,
            'redactionModes' => UserExportService::REDACTION_MODES,
        ]);
    }
}
