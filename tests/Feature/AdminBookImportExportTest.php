<?php

use App\Enums\OperationalLogStatus;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

function makeCsvUpload(string $name, string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents);
}

it('blocks non admins from admin book import export routes', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('admin.books.index'))->assertNotFound();
    $this->actingAs($user)->post(route('admin.books.import.store'), [])->assertNotFound();
    $this->actingAs($user)->post(route('admin.books.export.store'), [])->assertNotFound();
});

it('shows import export controls to admins', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.books.index'));

    $response->assertOk()
        ->assertSee('Import Books')
        ->assertSee('Export Books')
        ->assertSee('CSV Template');
});

it('imports valid csv files and logs completion', function () {
    Storage::disk('local')->deleteDirectory('imports/books');

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Technology']);

    $file = makeCsvUpload('books.csv', implode("\n", [
        'isbn,title,author,price,stock_quantity,category,description,publication_year',
        "9780306406157,Refactoring UI,Steve Schoger,49.99,5,{$category->name},Great book,2020",
    ]));

    $response = $this->actingAs($admin)->post(route('admin.books.import.store'), [
        'import_file' => $file,
        'duplicate_strategy' => 'skip',
    ]);

    $response->assertRedirect(route('admin.books.index'));

    expect(Book::where('isbn', '9780306406157')->exists())->toBeTrue();

    $importLog = ImportLog::latest()->first();
    expect($importLog)->not->toBeNull()
        ->and($importLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($importLog->success_count)->toBe(1);
});

it('skips duplicate imports when skip strategy is selected', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Fiction']);
    $book = Book::factory()->create([
        'category_id' => $category->id,
        'isbn' => '9780306406157',
        'title' => 'Original Title',
    ]);

    $file = makeCsvUpload('duplicates.csv', implode("\n", [
        'isbn,title,author,price,stock_quantity,category,description,publication_year',
        "9780306406157,Updated Title,New Author,20.00,7,{$category->name},Updated,2021",
    ]));

    $this->actingAs($admin)->post(route('admin.books.import.store'), [
        'import_file' => $file,
        'duplicate_strategy' => 'skip',
    ])->assertRedirect(route('admin.books.index'));

    expect($book->fresh()->title)->toBe('Original Title');
});

it('updates duplicate imports when update strategy is selected', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'Science']);
    $book = Book::factory()->create([
        'category_id' => $category->id,
        'isbn' => '9783161484100',
        'title' => 'Original Title',
    ]);

    $file = makeCsvUpload('duplicates.csv', implode("\n", [
        'isbn,title,author,price,stock_quantity,category,description,publication_year',
        "9783161484100,Updated Title,New Author,20.00,7,{$category->name},Updated,2021",
    ]));

    $this->actingAs($admin)->post(route('admin.books.import.store'), [
        'import_file' => $file,
        'duplicate_strategy' => 'update',
    ])->assertRedirect(route('admin.books.index'));

    expect($book->fresh()->title)->toBe('Updated Title')
        ->and((float) $book->fresh()->price)->toBe(20.0);
});

it('writes failure reports for malformed import rows', function () {
    Storage::disk('local')->deleteDirectory('imports/books/failures');

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'History']);

    $file = makeCsvUpload('invalid.csv', implode("\n", [
        'isbn,title,author,price,stock_quantity,category,description,publication_year',
        "not-an-isbn,Missing Price,Author,-5,-1,{$category->name},Desc,2020",
    ]));

    $this->actingAs($admin)->post(route('admin.books.import.store'), [
        'import_file' => $file,
        'duplicate_strategy' => 'skip',
    ])->assertRedirect(route('admin.books.index'));

    $importLog = ImportLog::latest()->first();

    expect($importLog->failure_count)->toBeGreaterThan(0)
        ->and($importLog->failure_report_path)->not->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.books.import.failure-report', $importLog))
        ->assertOk()
        ->assertDownload();
});

it('returns csv templates with the required headers', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.books.import.template', 'csv'));

    $response->assertOk()->assertDownload('book-import-template.csv');
    $content = file_get_contents($response->baseResponse->getFile()->getPathname());
    expect($content)->toContain('publication_year');
});

it('exports csv files with selected columns and logs the download', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Exported Book',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.books.export.store'), [
        'format' => 'csv',
        'columns' => ['title', 'isbn'],
    ]);

    $response->assertOk()->assertDownload();

    $exportLog = ExportLog::latest()->first();
    expect($exportLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($exportLog->downloaded_at)->not->toBeNull()
        ->and($exportLog->selected_columns)->toBe(['title', 'isbn']);
});

it('exports pdf files', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    Book::factory()->create(['category_id' => $category->id]);

    $response = $this->actingAs($admin)->post(route('admin.books.export.store'), [
        'format' => 'pdf',
        'columns' => ['title', 'author'],
    ]);

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

it('queues large exports and stores a downloadable file', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    Book::factory()->count(1001)->create([
        'category_id' => $category->id,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.books.export.store'), [
        'format' => 'csv',
        'columns' => ['title', 'isbn'],
    ]);

    $response->assertRedirect(route('admin.books.index'));

    $exportLog = ExportLog::latest()->first();
    expect($exportLog->record_count)->toBe(1001)
        ->and($exportLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($exportLog->output_path)->not->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.books.export.download', $exportLog))
        ->assertOk()
        ->assertDownload();
});
