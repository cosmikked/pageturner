<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class BookController extends Controller
{   
    // Only accepts JSON for now
    public function index(Request $request)
    {    
        if ($request->expectsJson()) {
            $validated = $request->validate([
                'category_id' => 'nullable|integer|exists:categories,id',
                'stock'       => 'nullable|in:In Stock,Out of Stock,Low Stock',
                'search'      => 'nullable|string|max:255',
                'limit'       => 'nullable|integer|min:1|max:100',
            ]);

            $limit = $validated['limit'] ?? 25;

            $query = Book::query();

            //check for url search params
            // if naay param, append to query 
            if($validated['category_id'] ?? null) {
                $query->where('category_id', $validated['category_id']);
            }

            if($validated['stock'] ?? null) {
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

            if($validated['search'] ?? null) {
                $searchTerm = $validated['search']; 
                $query->where(function($q) use ($searchTerm) {
                    $q->where('title', 'LIKE', "%{$searchTerm}%")
                        ->orWhere('author', 'LIKE', "%{$searchTerm}%"); 
                });
            }

            $books = $query->with('category')->paginate($limit);
            
            return response()->json($books, 200);
        }
        
        $books = Book::with('category')->get();
        return view('admin.books.index', compact('books'));
    }
    

    public function create()
    {
        //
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

        return response()->json($book->load('category'), 201);
    }

    public function show(string $id)
    {
        //
    }

    public function edit(string $id)
    {
        //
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

        return response()->json($book->load('category'), 200);
    }

    public function destroy(string $id)
    {
        $book = Book::findOrFail($id);

        Gate::authorize('delete', $book);

        $book->delete();

        return response()->json(null, 204);
    }
}
