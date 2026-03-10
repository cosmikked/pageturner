<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index() {
        Gate::authorize('view-admin-dashboard');

        $data = [
            'totalUserCount' => $this->getTotalUsers(),
            'totalCategoryCount' => $this->getTotalCategories(),
            'totalBookCount' => $this->getTotalBooks(null),
            'totalOrderCount' => $this->getTotalOrders(null),
            'totalPendingOrders' => $this->getTotalOrders('pending'),
            'totalProcessingOrders' => $this->getTotalOrders('processing'),
            'totalShippedOrders' => $this->getTotalOrders('shipped'),
            'totalCompletedOrders' => $this->getTotalOrders('completed'),
            'totalCancelledOrders' => $this->getTotalOrders('cancelled'),
            'recentOrders' => $this->getRecentOrders(10),
            'recentReviews' => $this->getRecentReviews(10)
        ];

        return view('admin.dashboard', $data);
    }

    public function getTotalUsers() {
        return User::where('role', 'customer')->count();
    }

    public function getTotalCategories() {
        return Category::count();
    }

    public function getTotalBooks(?String $category) {
        if(is_null($category)) {
            return Book::count();
        }

        $categoryId = Category::where('name', $category)->value('id');
        return Book::where('category_id', $categoryId)->count();
    }   

    public function getTotalOrders(?String $status) {
        if(is_null($status)) {
            return Order::count();
        }
        return Order::where('status', $status)->with('customer')->count();
    }

    public function getRecentOrders(int $count) {
        return Order::latest()->with('customer')->limit($count)->get();
    }

    public function getRecentReviews(int $count) {
        return Review::latest()->with(['customer', 'book'])->limit($count)->get();
    }

}
