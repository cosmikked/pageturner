<?php

namespace Database\Factories;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class BookFactory extends Factory
{
    protected $model = Book::class;

    public function definition(): array
    {
        return [
            'category_id' => Category::inRandomOrder()->first()?->id ?? Category::factory(),
            'title' => $this->faker->sentence(rand(2, 6), false),
            'isbn' => $this->faker->unique()->isbn13(),
            'price' => $this->faker->randomFloat(2, 5, 150),
            'stock_quantity' => $this->faker->numberBetween(0, 500),
            'description' => $this->faker->paragraphs(3, true),
            'cover_image_url' => $this->faker->imageUrl(300, 400, 'books'),
            'author' => $this->faker->name(),
            'publication_year' => $this->faker->numberBetween(1900, 2026),
        ];
    }
}
