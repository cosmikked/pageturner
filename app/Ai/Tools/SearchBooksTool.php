<?php

namespace App\Ai\Tools;

use App\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class SearchBooksTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Search the bookstore catalog by title, author, or category and return matching books with price and rating.';
    }

    public function handle(Request $request): Stringable|string
    {
        $query = trim((string) $request->string('query'));
        $limit = max(1, min(6, (int) $request->integer('limit', 4)));

        if ($query === '') {
            return 'A search query is required to look up books.';
        }

        $books = Book::query()
            ->with('category')
            ->where('stock_quantity', '>', 0)
            ->where(function ($builder) use ($query) {
                $builder->where('title', 'like', "%{$query}%")
                    ->orWhere('author', 'like', "%{$query}%")
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$query}%"));
            })
            ->orderByDesc('average_rating')
            ->limit($limit)
            ->get();

        if ($books->isEmpty()) {
            return 'No in-stock books matched that search.';
        }

        return $books->map(fn ($book) => [
            'id' => $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'category' => $book->category?->name,
            'price' => (float) $book->price,
            'average_rating' => (float) ($book->average_rating ?? 0),
            'url' => route('books.show', $book),
        ])->toJson(JSON_PRETTY_PRINT);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->required(),
            'limit' => $schema->integer()->required(),
        ];
    }
}
