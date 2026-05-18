<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Users (20) ──────────────────────────────────────────────────
        $this->command->info('Seeding users...');
        User::factory()->admin()->create();
        User::factory(20)->customer()->create();

        $userIds = User::pluck('id')->toArray();

        // ── 2. Categories (10) ─────────────────────────────────────────────
        $this->command->info('Seeding categories...');
        Category::factory(10)->create();

        $categories = Category::all();

        // ── 3. Books (100 per category = 1 000) ────────────────────────────
        $this->command->info('Seeding books (100 per category)...');
        foreach ($categories as $category) {
            Book::factory(100)->create(['category_id' => $category->id]);
        }

        $bookIds = Book::pluck('id')->toArray();

        // ── 4. Orders (10 per user = 200) ────────────────────────────────
        $this->command->info('Seeding orders (10 per user)...');
        $statuses = ['pending', 'processing', 'shipped', 'delivered', 'completed', 'cancelled'];

        foreach ($userIds as $userId) {
            $rows = [];
            for ($i = 0; $i < 10; $i++) {
                $now = now()->toDateTimeString();
                $rows[] = [
                    'customer_id'      => $userId,
                    'total_amount'     => fake()->randomFloat(2, 500, 5000),
                    'status'           => $statuses[array_rand($statuses)],
                    'street'           => fake()->streetAddress(),
                    'baranggay'        => fake()->word(),
                    'city'             => fake()->city(),
                    'province'         => fake()->state(),
                    'postal_code'      => fake()->postcode(),
                    'reference_number' => strtoupper(Str::random(12)),
                    'item_count'       => 0,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }
            DB::table('orders')->insert($rows);
        }

        $orderIds = Order::pluck('id')->toArray();

        // ── 5. Order items (5–10 per order) ────────────────────────────────
        $this->command->info('Seeding order items (5-10 per order)...');
        $chunk = [];
        foreach ($orderIds as $orderId) {
            $count = rand(5, 10);
            $pickedBooks = (array) array_rand(array_flip($bookIds), min($count, count($bookIds)));
            foreach ($pickedBooks as $bookId) {
                $now = now()->toDateTimeString();
                $chunk[] = [
                    'order_id'   => $orderId,
                    'book_id'    => $bookId,
                    'quantity'   => rand(1, 10),
                    'unit_price' => fake()->randomFloat(2, 150, 1000),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if (count($chunk) >= 500) {
                DB::table('order_items')->insert($chunk);
                $chunk = [];
            }
        }
        if (!empty($chunk)) {
            DB::table('order_items')->insert($chunk);
        }

        // ── Update denormalized item_count on orders ────────────────────────
        $this->command->info('Updating order item counts...');
        DB::statement('
            UPDATE orders
            SET item_count = (
                SELECT COUNT(*) FROM order_items WHERE order_items.order_id = orders.id
            )
        ');

        // ── 6. Reviews (50 per book = 50 000) ──────────────────────────────
        $this->command->info('Seeding reviews (50 per book)...');
        $chunk = [];
        foreach ($bookIds as $bookId) {
            for ($i = 0; $i < 50; $i++) {
                $now = now()->toDateTimeString();
                $chunk[] = [
                    'customer_id' => $userIds[array_rand($userIds)],
                    'book_id'     => $bookId,
                    'rating'      => rand(1, 5),
                    'comment'     => fake()->optional(0.8)->paragraph(),
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ];
            }
            if (count($chunk) >= 1000) {
                DB::table('reviews')->insert($chunk);
                $chunk = [];
            }
        }
        if (!empty($chunk)) {
            DB::table('reviews')->insert($chunk);
        }

        // ── Update denormalized average_rating on books ───────────────────
        $this->command->info('Updating book average ratings...');
        DB::statement('
            UPDATE books
            SET average_rating = (
                SELECT COALESCE(AVG(reviews.rating), 0)
                FROM reviews
                WHERE reviews.book_id = books.id
            )
        ');

        // -- 7. Audit logs --------------------------------------------------------
        $this->call(AuditSeeder::class);

        $this->command->info('Done! Database seeded successfully.');
    }
}
