@extends('layouts.admin')

@section('page-title', 'User Management')
@section('content')
    @php
        $importHasErrors = $errors->has('import_file')
            || $errors->has('duplicate_strategy')
            || $errors->has('role')
            || $errors->has('default_password');
        $exportHasErrors = $errors->has('format')
            || $errors->has('role')
            || $errors->has('verification_status')
            || $errors->has('date_from')
            || $errors->has('date_to')
            || $errors->has('redaction_mode')
            || $errors->has('columns')
            || $errors->has('columns.*');
        $activePanel = $importHasErrors ? 'import' : ($exportHasErrors ? 'export' : null);
    @endphp

    <style>
        [x-cloak] { display: none !important; }
    </style>

    <div x-data="{ activePanel: @js($activePanel) }" class="relative">
        <div class="mb-8 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <h2 class="text-3xl font-bold text-base-content">User Management</h2>
                <p class="mt-1 text-base-content/60">Manage users, bulk-import institutional accounts, and export redacted user records.</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline gap-2" @click="activePanel = 'import'">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M7 10l5 5 5-5M12 15V3" />
                    </svg>
                    Import Users
                </button>
                <button type="button" class="btn btn-outline gap-2" @click="activePanel = 'export'">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1M7 14l5-5 5 5M12 9v12" />
                    </svg>
                    Export Users
                </button>
            </div>
        </div>

        <div class="card mb-6 border border-base-300 bg-base-100">
            <div class="card-body p-4">
                <form method="GET" action="{{ route('admin.users.index') }}" class="grid gap-4 lg:grid-cols-4">
                    <div>
                        <label class="label" for="search">
                            <span class="label-text font-medium">Search</span>
                        </label>
                        <input id="search" type="text" name="search" value="{{ $validated['search'] ?? '' }}" class="input input-bordered w-full" placeholder="Name or email" />
                    </div>

                    <div>
                        <label class="label" for="filter_role">
                            <span class="label-text font-medium">Role</span>
                        </label>
                        <select id="filter_role" name="role" class="select select-bordered w-full">
                            <option value="">All roles</option>
                            <option value="customer" @selected(($validated['role'] ?? '') === 'customer')>Customer</option>
                            <option value="admin" @selected(($validated['role'] ?? '') === 'admin')>Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="label" for="filter_verification_status">
                            <span class="label-text font-medium">Verification</span>
                        </label>
                        <select id="filter_verification_status" name="verification_status" class="select select-bordered w-full">
                            <option value="">Any</option>
                            <option value="verified" @selected(($validated['verification_status'] ?? '') === 'verified')>Verified</option>
                            <option value="unverified" @selected(($validated['verification_status'] ?? '') === 'unverified')>Unverified</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="btn btn-primary btn-sm">Apply Filters</button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-ghost btn-sm">Reset</a>
                    </div>
                </form>
            </div>
        </div>

        <div
            x-cloak
            x-show="activePanel"
            x-transition.opacity
            class="fixed inset-0 z-40 bg-black/40"
            @click="activePanel = null"
        ></div>

        <aside
            x-cloak
            x-show="activePanel === 'import'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl overflow-y-auto border-l border-base-300 bg-base-100 shadow-2xl"
        >
            <div class="sticky top-0 flex items-center justify-between border-b border-base-300 bg-base-100 px-6 py-4">
                <div>
                    <h3 class="text-lg font-semibold">Import Users</h3>
                    <p class="text-sm text-base-content/60">Bulk-create users with one shared role and a required first-login password change.</p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm btn-square" @click="activePanel = null">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-6 p-6">
                <div class="flex gap-2">
                    <a href="{{ route('admin.users.import.template', 'csv') }}" class="btn btn-sm btn-outline">CSV Template</a>
                    <a href="{{ route('admin.users.import.template', 'xlsx') }}" class="btn btn-sm btn-outline">XLSX Template</a>
                </div>

                <form method="POST" action="{{ route('admin.users.import.store') }}" enctype="multipart/form-data" class="grid gap-4">
                    @csrf
                    <div>
                        <label class="label" for="import_file">
                            <span class="label-text font-medium">Import File</span>
                        </label>
                        <input id="import_file" type="file" name="import_file" class="file-input file-input-bordered w-full" accept=".csv,.xlsx" />
                        @error('import_file')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="duplicate_strategy">
                                <span class="label-text font-medium">Duplicate Handling</span>
                            </label>
                            <select id="duplicate_strategy" name="duplicate_strategy" class="select select-bordered w-full">
                                <option value="skip" @selected(old('duplicate_strategy', 'skip') === 'skip')>Skip existing emails</option>
                                <option value="update" @selected(old('duplicate_strategy') === 'update')>Update existing emails</option>
                            </select>
                            @error('duplicate_strategy')
                                <p class="mt-1 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="label" for="import_role">
                                <span class="label-text font-medium">Assigned Role</span>
                            </label>
                            <select id="import_role" name="role" class="select select-bordered w-full">
                                <option value="customer" @selected(old('role', 'customer') === 'customer')>Customer</option>
                                <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                            </select>
                            @error('role')
                                <p class="mt-1 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label class="label" for="default_password">
                            <span class="label-text font-medium">Default Password</span>
                        </label>
                        <input id="default_password" type="password" name="default_password" class="input input-bordered w-full" />
                        <p class="mt-1 text-sm text-base-content/60">Every imported user gets this password first, then must change it after login.</p>
                        @error('default_password')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary justify-self-start">Queue Import</button>
                </form>

                <div>
                    <h4 class="mb-2 font-medium">Recent Import Operations</h4>
                    <div class="overflow-x-auto rounded-box border border-base-300">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>File</th>
                                    <th>Status</th>
                                    <th>Progress</th>
                                    <th>Failures</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentImportLogs as $importLog)
                                    <tr>
                                        <td>{{ $importLog->filename }}</td>
                                        <td><span class="badge">{{ $importLog->status->value }}</span></td>
                                        <td>{{ $importLog->processed_rows }}/{{ $importLog->total_rows ?: '?' }}</td>
                                        <td>
                                            @if ($importLog->failure_report_path)
                                                <a href="{{ route('admin.users.import.failure-report', $importLog) }}" class="link link-primary">
                                                    {{ $importLog->failure_count }} issues
                                                </a>
                                            @else
                                                {{ $importLog->failure_count }}
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-base-content/50">No user imports yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </aside>

        <aside
            x-cloak
            x-show="activePanel === 'export'"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="fixed inset-y-0 right-0 z-50 w-full max-w-2xl overflow-y-auto border-l border-base-300 bg-base-100 shadow-2xl"
        >
            <div class="sticky top-0 flex items-center justify-between border-b border-base-300 bg-base-100 px-6 py-4">
                <div>
                    <h3 class="text-lg font-semibold">Export Users</h3>
                    <p class="text-sm text-base-content/60">Export user records with role, verification, date, and PII-redaction controls.</p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm btn-square" @click="activePanel = null">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-6 p-6">
                <form method="POST" action="{{ route('admin.users.export.store') }}" class="grid gap-4">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="format">
                                <span class="label-text font-medium">Format</span>
                            </label>
                            <select id="format" name="format" class="select select-bordered w-full">
                                @foreach (['csv' => 'CSV', 'xlsx' => 'XLSX', 'pdf' => 'PDF'] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('format', 'csv') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('format')
                                <p class="mt-1 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="label" for="redaction_mode">
                                <span class="label-text font-medium">PII Redaction</span>
                            </label>
                            <select id="redaction_mode" name="redaction_mode" class="select select-bordered w-full">
                                @foreach ($redactionModes as $value => $label)
                                    <option value="{{ $value }}" @selected(old('redaction_mode', 'none') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('redaction_mode')
                                <p class="mt-1 text-sm text-error">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="export_role">
                                <span class="label-text font-medium">Role</span>
                            </label>
                            <select id="export_role" name="role" class="select select-bordered w-full">
                                <option value="">Any</option>
                                <option value="customer" @selected(old('role') === 'customer')>Customer</option>
                                <option value="admin" @selected(old('role') === 'admin')>Admin</option>
                            </select>
                        </div>
                        <div>
                            <label class="label" for="export_verification_status">
                                <span class="label-text font-medium">Verification</span>
                            </label>
                            <select id="export_verification_status" name="verification_status" class="select select-bordered w-full">
                                <option value="">Any</option>
                                <option value="verified" @selected(old('verification_status') === 'verified')>Verified</option>
                                <option value="unverified" @selected(old('verification_status') === 'unverified')>Unverified</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="label" for="date_from">
                                <span class="label-text font-medium">Created From</span>
                            </label>
                            <input id="date_from" type="date" name="date_from" value="{{ old('date_from') }}" class="input input-bordered w-full" />
                        </div>
                        <div>
                            <label class="label" for="date_to">
                                <span class="label-text font-medium">Created To</span>
                            </label>
                            <input id="date_to" type="date" name="date_to" value="{{ old('date_to') }}" class="input input-bordered w-full" />
                        </div>
                    </div>

                    <div>
                        <label class="label">
                            <span class="label-text font-medium">Columns</span>
                        </label>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($exportableColumns as $column => $label)
                                <label class="label cursor-pointer justify-start gap-2 rounded border border-base-300 px-3 py-2">
                                    <input type="checkbox" name="columns[]" value="{{ $column }}" class="checkbox checkbox-sm"
                                        @checked(in_array($column, old('columns', array_keys($exportableColumns)), true)) />
                                    <span class="label-text">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('columns')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary justify-self-start">Run Export</button>
                </form>

                <div>
                    <h4 class="mb-2 font-medium">Recent Export Operations</h4>
                    <div class="overflow-x-auto rounded-box border border-base-300">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Format</th>
                                    <th>Status</th>
                                    <th>Records</th>
                                    <th>Download</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recentExportLogs as $exportLog)
                                    <tr>
                                        <td>{{ strtoupper($exportLog->file_format) }}</td>
                                        <td><span class="badge">{{ $exportLog->status->value }}</span></td>
                                        <td>{{ $exportLog->record_count }}</td>
                                        <td>
                                            @if ($exportLog->output_path)
                                                <a href="{{ route('admin.users.export.download', $exportLog) }}" class="link link-primary">Download</a>
                                            @else
                                                <span class="text-base-content/50">Pending</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-base-content/50">No user exports yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </aside>

        <div class="card overflow-x-auto border border-base-300 bg-base-100">
            <div class="overflow-x-auto">
                <table class="table table-zebra w-full">
                    <thead>
                        <tr class="border-b border-base-300 bg-base-200">
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Verification</th>
                            <th>Password Reset Required</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            <tr>
                                <td class="font-medium">{{ $user->name }}</td>
                                <td>{{ $user->email }}</td>
                                <td><span class="badge badge-outline">{{ ucfirst($user->role) }}</span></td>
                                <td>
                                    @if ($user->email_verified_at)
                                        <span class="badge badge-success badge-outline">Verified</span>
                                    @else
                                        <span class="badge badge-warning badge-outline">Unverified</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($user->must_change_password)
                                        <span class="badge badge-error badge-outline">Required</span>
                                    @else
                                        <span class="badge badge-success badge-outline">No</span>
                                    @endif
                                </td>
                                <td>{{ $user->created_at?->format('F j, Y') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-base-content/50">No users matched the current filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4">
                {{ $users->links() }}
            </div>
        </div>
    </div>
@endsection
