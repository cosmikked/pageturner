<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

class CategoryFactory extends Factory
{
    protected $model = Category::class;

    private static array $usedNames = [];

    public function definition(): array
    {
        $genres = [
            'Fiction', 'Non-Fiction', 'Science Fiction', 'Fantasy', 'Mystery',
            'Thriller', 'Romance', 'Horror', 'Biography', 'History',
            'Science', 'Self-Help', 'Children', 'Young Adult', 'Poetry',
            'Drama', 'Comics', 'Travel', 'Cooking', 'Art',
            'Philosophy', 'Religion', 'Business', 'Technology', 'Health',
        ];

        $available = array_diff($genres, self::$usedNames);
        if (empty($available)) {
            $name = $this->faker->unique()->word() . ' Books';
        } else {
            $name = $this->faker->randomElement($available);
        }
        self::$usedNames[] = $name;

        return [
            'name' => $name,
            'description' => $this->faker->paragraph(),
            'image_url' => $this->faker->imageUrl(640, 480, 'books'),
        ];
    }
}
