<?php

namespace App\Ai\Tools;

use App\Models\Book;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetBookDetailsTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Get details for a specific book by title, including author, price, stock, category, rating, and page URL.';
    }

    public function handle(Request $request): Stringable|string
    {
        $title = trim((string) $request->string('title'));

        if ($title === '') {
            return 'A book title is required for this lookup.';
        }

        $book = Book::query()
            ->with('category')
            ->where('title', 'like', "%{$title}%")
            ->orderByDesc('average_rating')
            ->first();

        if (! $book) {
            return 'No book details were found for that title.';
        }

        return json_encode([
            'id' => $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'category' => $book->category?->name,
            'price' => (float) $book->price,
            'stock_quantity' => (int) $book->stock_quantity,
            'average_rating' => (float) ($book->average_rating ?? 0),
            'description' => (string) $book->description,
            'url' => route('books.show', $book),
        ], JSON_PRETTY_PRINT);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
        ];
    }
}
