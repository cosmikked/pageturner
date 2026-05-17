<?php

use App\Enums\OperationalLogStatus;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

function makeUserCsvUpload(string $name, string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents);
}

it('blocks non admins from admin user import export routes', function () {
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)->get(route('admin.users.index'))->assertNotFound();
    $this->actingAs($customer)->post(route('admin.users.import.store'), [])->assertNotFound();
    $this->actingAs($customer)->post(route('admin.users.export.store'), [])->assertNotFound();
});

it('shows user import export controls to admins', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Import Users')
        ->assertSee('Export Users')
        ->assertSee('Default Password');
});

it('imports users with the selected role and shared default password', function () {
    Storage::disk('public')->deleteDirectory('imports/users');

    $admin = User::factory()->admin()->create();
    $defaultPassword = 'Welcome123!';

    $response = $this->actingAs($admin)->post(route('admin.users.import.store'), [
        'import_file' => makeUserCsvUpload('users.csv', implode("\n", [
            'name,email',
            'Alice Smith,alice@example.com',
            'Bob Jones,bob@example.com',
        ])),
        'duplicate_strategy' => 'skip',
        'role' => 'customer',
        'default_password' => $defaultPassword,
    ]);

    $response->assertRedirect(route('admin.users.index'));

    $alice = User::where('email', 'alice@example.com')->first();
    $bob = User::where('email', 'bob@example.com')->first();
    $importLog = ImportLog::latest()->first();

    expect($alice)->not->toBeNull()
        ->and($bob)->not->toBeNull()
        ->and($alice->role)->toBe('customer')
        ->and($alice->must_change_password)->toBeTrue()
        ->and(Hash::check($defaultPassword, $alice->password))->toBeTrue()
        ->and($importLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($importLog->success_count)->toBe(2);
});

it('skips duplicate users when skip strategy is selected', function () {
    $admin = User::factory()->admin()->create();
    $existingUser = User::factory()->customer()->create([
        'email' => 'existing@example.com',
        'name' => 'Original Name',
    ]);

    $originalPassword = $existingUser->password;

    $this->actingAs($admin)->post(route('admin.users.import.store'), [
        'import_file' => makeUserCsvUpload('users.csv', implode("\n", [
            'name,email',
            'Updated Name,existing@example.com',
        ])),
        'duplicate_strategy' => 'skip',
        'role' => 'admin',
        'default_password' => 'Welcome123!',
    ])->assertRedirect(route('admin.users.index'));

    expect($existingUser->fresh()->name)->toBe('Original Name')
        ->and($existingUser->fresh()->role)->toBe('customer')
        ->and($existingUser->fresh()->password)->toBe($originalPassword);
});

it('updates safe fields without overwriting passwords when duplicate update is selected', function () {
    $admin = User::factory()->admin()->create();
    $existingUser = User::factory()->customer()->create([
        'email' => 'existing@example.com',
        'name' => 'Original Name',
        'must_change_password' => false,
    ]);

    $originalPassword = $existingUser->password;

    $this->actingAs($admin)->post(route('admin.users.import.store'), [
        'import_file' => makeUserCsvUpload('users.csv', implode("\n", [
            'name,email',
            'Updated Name,existing@example.com',
        ])),
        'duplicate_strategy' => 'update',
        'role' => 'admin',
        'default_password' => 'Welcome123!',
    ])->assertRedirect(route('admin.users.index'));

    $updatedUser = $existingUser->fresh();

    expect($updatedUser->name)->toBe('Updated Name')
        ->and($updatedUser->role)->toBe('admin')
        ->and($updatedUser->must_change_password)->toBeTrue()
        ->and($updatedUser->password)->toBe($originalPassword);
});

it('writes failure reports for malformed user import rows', function () {
    Storage::disk('public')->deleteDirectory('imports/users/failures');

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.import.store'), [
        'import_file' => makeUserCsvUpload('invalid-users.csv', implode("\n", [
            'name,email',
            'Bad Email,not-an-email',
        ])),
        'duplicate_strategy' => 'skip',
        'role' => 'customer',
        'default_password' => 'Welcome123!',
    ])->assertRedirect(route('admin.users.index'));

    $importLog = ImportLog::latest()->first();

    expect($importLog->failure_count)->toBeGreaterThan(0)
        ->and($importLog->failure_report_path)->not->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.users.import.failure-report', $importLog))
        ->assertOk()
        ->assertDownload();
});

it('returns user import templates with the required headers', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.users.import.template', 'csv'));

    $response->assertOk()->assertDownload('user-import-template.csv');
    $content = file_get_contents($response->baseResponse->getFile()->getPathname());

    expect($content)->toContain('"name","email"');
});

it('forces imported users to change their password before continuing', function () {
    $importedUser = User::factory()->customer()->create([
        'email' => 'imported@example.com',
        'password' => Hash::make('Welcome123!'),
        'must_change_password' => true,
    ]);

    $response = $this->post(route('login'), [
        'email' => 'imported@example.com',
        'password' => 'Welcome123!',
    ]);

    $response->assertRedirect(route('profile.edit'));

    $this->actingAs($importedUser)
        ->get(route('home'))
        ->assertRedirect(route('profile.edit'));

    $this->actingAs($importedUser)
        ->put(route('password.update'), [
            'current_password' => 'Welcome123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])
        ->assertRedirect();

    expect($importedUser->fresh()->must_change_password)->toBeFalse();

    $this->actingAs($importedUser)
        ->get(route('customer.dashboard'))
        ->assertOk();
});

it('also blocks imported admins from admin pages until they change their password', function () {
    $admin = User::factory()->admin()->create([
        'password' => Hash::make('Welcome123!'),
        'must_change_password' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertRedirect(route('profile.edit'));
});

it('exports redacted user data as csv and logs the download', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    User::factory()->customer()->create([
        'name' => 'Alice Example',
        'email' => 'alice@example.com',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.users.export.store'), [
        'format' => 'csv',
        'role' => 'customer',
        'verification_status' => 'verified',
        'redaction_mode' => 'redact_names_and_emails',
        'columns' => ['name', 'email', 'role'],
    ]);

    $response->assertOk()->assertDownload();

    $content = file_get_contents($response->baseResponse->getFile()->getPathname());
    $exportLog = ExportLog::latest()->first();

    expect($content)->toContain('[REDACTED NAME]')
        ->and($content)->toContain('[REDACTED EMAIL]')
        ->and($exportLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($exportLog->metadata['redaction_mode'])->toBe('redact_names_and_emails')
        ->and($exportLog->downloaded_at)->not->toBeNull();
});

it('exports user data as pdf', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    User::factory()->customer()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.export.store'), [
        'format' => 'pdf',
        'redaction_mode' => 'none',
        'columns' => ['name', 'email', 'role'],
    ]);

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

it('queues large user exports and stores a downloadable file', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    User::factory()->count(1001)->customer()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.export.store'), [
        'format' => 'csv',
        'redaction_mode' => 'none',
        'columns' => ['name', 'email', 'role'],
    ]);

    $response->assertRedirect(route('admin.users.index'));

    $exportLog = ExportLog::latest()->first();

    expect($exportLog->record_count)->toBeGreaterThan(1000)
        ->and($exportLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($exportLog->output_path)->not->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.users.export.download', $exportLog))
        ->assertOk()
        ->assertDownload();
});
