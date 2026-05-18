<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Services\AuditTrailService;
use App\Services\BookExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{   
    public function index(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|integer|exists:categories,id',
            'stock'       => 'nullable|in:In Stock,Out of Stock,Low Stock',
            'search'      => 'nullable|string|max:255',
            'limit'       => 'nullable|integer|min:1|max:100',
        ]);

        $limit = $validated['limit'] ?? 25;

        $query = Book::query()->with('category');

        if (($validated['category_id'] ?? null) !== null && $validated['category_id'] !== '') {
            $query->where('category_id', $validated['category_id']);
        }

        if (($validated['stock'] ?? null) !== null && $validated['stock'] !== '') {
            switch ($validated['stock']) {
                case 'In Stock':
                    $query->where('stock_quantity', '>', 0);
                    break;

                case 'Out of Stock':
                    $query->where('stock_quantity', 0);
                    break;

                case 'Low Stock':
                    $query->where('stock_quantity', '<', 10);
                    break;
            }
        }

        if (($validated['search'] ?? null) !== null && $validated['search'] !== '') {
            $searchTerm = $validated['search'];
            $query->where(function ($q) use ($searchTerm) {
                $q->where('title', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('author', 'LIKE', "%{$searchTerm}%")
                    ->orWhere('isbn', 'LIKE', "%{$searchTerm}%");
            });
        }

        $books = $query->orderBy('id', 'desc')->paginate($limit)->withQueryString();
        $categories = Category::query()->orderBy('name')->get();

        $recentImportLogs = ImportLog::latest()->limit(5)->get();
        $recentExportLogs = ExportLog::latest()->limit(5)->get();
        $exportableColumns = BookExportService::AVAILABLE_COLUMNS;

        return view('admin.books.index', compact(
            'books',
            'categories',
            'validated',
            'recentImportLogs',
            'recentExportLogs',
            'exportableColumns'
        ));
    }
    

    public function create()
    {
        Gate::authorize('create', Book::class);

        $categories = Category::query()->orderBy('name')->get();

        return view('admin.books.create', compact('categories'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Book::class);

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'category_id'      => 'required|integer|exists:categories,id',
            'author'           => 'required|string|max:255',
            'isbn'             => 'required|string|max:20|unique:books,isbn',
            'price'            => 'required|numeric|min:0',
            'stock_quantity'   => 'required|integer|min:0',
            'publication_year' => 'required|integer|min:1000|max:9999',
            'description'      => 'required|string',
            'cover_image_url'  => 'nullable|string|max:5120',
            'cover_image'      => 'nullable|image|max:5120',
        ]);

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('book_covers', 'public');
            $validated['cover_image_url'] = Storage::url($path);
        }

        unset($validated['cover_image']);
        $validated['cover_image_url'] = $validated['cover_image_url'] ?: null;

        $book = Book::create($validated);

        return redirect()
            ->route('admin.books.index')
            ->with('success', "Book '{$book->title}' created.");
    }

    public function show(string $id)
    {
        $book = Book::findOrFail($id);

        Gate::authorize('update', $book);

        return redirect()->route('admin.books.edit', $book);
    }

    public function edit(string $id)
    {
        $book = Book::with('category')->findOrFail($id);

        Gate::authorize('update', $book);

        $categories = Category::query()->orderBy('name')->get();

        return view('admin.books.edit', compact('book', 'categories'));
    }

    public function update(Request $request, string $id)
    {
        $book = Book::findOrFail($id);

        Gate::authorize('update', $book);

        $validated = $request->validate([
            'title'            => 'sometimes|string|max:255',
            'category_id'      => 'sometimes|integer|exists:categories,id',
            'author'           => 'sometimes|string|max:255',
            'isbn'             => 'sometimes|string|max:20|unique:books,isbn,' . $book->id,
            'price'            => 'sometimes|numeric|min:0',
            'stock_quantity'   => 'sometimes|integer|min:0',
            'publication_year' => 'sometimes|integer|min:1000|max:9999',
            'description'      => 'sometimes|string',
            'cover_image_url'  => 'sometimes|nullable|string|max:2048',
            'cover_image'      => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('book_covers', 'public');
            $validated['cover_image_url'] = Storage::url($path);
        }

        unset($validated['cover_image']);

        $book->update($validated);

        return redirect()
            ->route('admin.books.index')
            ->with('success', "Book '{$book->title}' updated.");
    }

    public function destroy(string $id, AuditTrailService $auditTrailService)
    {
        $book = Book::findOrFail($id);

        Gate::authorize('delete', $book);

        $oldValues = [
            'title' => $book->title,
            'isbn' => $book->isbn,
            'price' => $book->price,
            'stock_quantity' => $book->stock_quantity,
        ];

        $book->delete();

        $auditTrailService->record(
            'admin_resource_deleted',
            $book,
            $oldValues,
            [],
            ['resource' => 'book'],
            ['critical', 'catalog'],
            request()->user(),
        );

        return redirect()
            ->route('admin.books.index')
            ->with('success', "Book '{$book->title}' deleted.");
    }
}
