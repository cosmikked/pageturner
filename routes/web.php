<?php

use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\BookExportController as AdminBookExportController;
use App\Http\Controllers\Admin\BookImportController as AdminBookImportController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\OrderExportController as AdminOrderExportController;
use App\Http\Controllers\Admin\ReportsController as AdminReportsController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\BrowseCatalogController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\OrderController;
use App\Http\Controllers\Customer\OrderExportController as CustomerOrderExportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [BrowseCatalogController::class, 'landing'])->name('home');

// Route::get('/dashboard', function () {
//     return view('dashboard');
// })->middleware(['auth', 'verified'])->name('home');

// ======== PUBLIC ROUTES ========= // 
Route::get('/categories', [BrowseCatalogController::class, 'showAllCategories'])->name('categories.index');
Route::get('/books', [BrowseCatalogController::class, 'showAllBooks'])->name('books.index');
Route::get('/books/{book}', [BrowseCatalogController::class, 'show'])->name('books.show');

// anyone except admins can access these routes 
Route::middleware('can:view-cart')->prefix('cart')->name('cart.')->group(function () {
    Route::get('', [CartController::class, 'index'])->name('index');
    Route::post('/add', [CartController::class, 'add'])->name('add');
    Route::patch('/update/{book}', [CartController::class, 'update'])->name('update');
    Route::delete('/delete/{book}', [CartController::class, 'remove'])->name('remove');
    Route::delete('/clear', [CartController::class, 'clear'])->name('clear');
});



// ======== AUTHENTICATED ROUTES ========= // 
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $user = auth()->user();

        return redirect()->route($user && $user->isAdmin() ? 'admin.dashboard' : 'customer.dashboard');
    })->name('dashboard');

    Route::get('/user/dashboard', [DashboardController::class, 'index'])->name('customer.dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->prefix('orders')->name('orders.')->group(function () {
    Route::get('', [OrderController::class, 'index'])->name('index');
    Route::get('/{order}', [OrderController::class, 'show'])->name('show');
    Route::get('/{order}/invoice', [CustomerOrderExportController::class, 'invoice'])->name('invoice');
    Route::post('/export-history', [CustomerOrderExportController::class, 'history'])->name('history.export');
    Route::get('/exports/{exportLog}/download', [CustomerOrderExportController::class, 'download'])->name('history.download');
    Route::post('', [OrderController::class, 'store'])->name('store');
    Route::patch('/{order}/edit', [OrderController::class, 'edit'])->name('edit');
    Route::delete('/{order}/delete', [OrderController::class, 'destroy'])->name('delete');
});

Route::middleware(['auth', 'verified'])->prefix('/book/{book}/reviews')->name('reviews.')->group(function () {
    Route::get('', [ReviewController::class, 'index'])->name('index')->withoutMiddleware('verified');
    Route::post('', [ReviewController::class, 'store'])->name('store');
    Route::delete('/{review}/delete', [ReviewController::class, 'destroy'])->name('delete');
});

// ======== AUTHENTICATED ROUTES (ADMIN-BLOCKED)========= //
Route::get('/checkout', [OrderController::class, 'create'])->middleware(['auth'])->name('checkout.index')->can('view-cart');
Route::post('/checkout', [OrderController::class, 'store'])->middleware(['auth'])->name('checkout.store')->can('view-cart');
Route::get('/checkout/success/{order}', [OrderController::class, 'success'])->middleware(['auth'])->name('checkout.success')->can('view-cart');


// ======== ADMIN ROUTES ========= // 
Route::middleware(['auth', 'is_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('categories', AdminCategoryController::class)->names('categories');
    Route::resource('books', AdminBookController::class)->names('books');
    Route::post('books/import', [AdminBookImportController::class, 'store'])->name('books.import.store');
    Route::get('books/import/template/{format}', [AdminBookImportController::class, 'template'])->name('books.import.template');
    Route::get('books/import/{importLog}/failure-report', [AdminBookImportController::class, 'failureReport'])->name('books.import.failure-report');
    Route::post('books/export', [AdminBookExportController::class, 'store'])->name('books.export.store');
    Route::get('books/export/{exportLog}/download', [AdminBookExportController::class, 'download'])->name('books.export.download');

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('', [AdminOrderController::class, 'index'])->name('index');
        Route::post('/export', [AdminOrderExportController::class, 'store'])->name('export.store');
        Route::get('/exports/{exportLog}/download', [AdminOrderExportController::class, 'download'])->name('export.download');
        Route::delete('/{order}/delete', [AdminOrderController::class, 'destroy'])->name('delete');
        Route::patch('/{order}/edit', [AdminOrderController::class, 'update'])->name('edit');
        Route::patch('/{order}/update-status', [AdminOrderController::class, 'updateStatus'])->name('update-status');
    });

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('', [AdminReportsController::class, 'index'])->name('index');
        Route::post('/revenue-summary', [AdminReportsController::class, 'exportRevenueSummary'])->name('revenue-summary.export');
        Route::get('/exports/{exportLog}/download', [AdminReportsController::class, 'download'])->name('download');
    });

    Route::prefix('reviews')->name('reviews.')->group(function () {
        Route::get('', [AdminReviewController::class, 'index'])->name('index');
        Route::delete('/{review}', [AdminReviewController::class, 'destroy'])->name('delete');
    });
});

require __DIR__.'/auth.php';



// admin only routes 
// categories - index, create, store, show, edit, update, destroy
// books - index, create, store, show, edit, update, destroy
// orders - index, show, update, destroy
// reviews - index, show, destroy 

// authenticated user routes 
// categories - index, show
// books - index, show
// orders - index, show, create, store, update 
// reviews - index, show, create, store, update, destroy 
// cart


// guests 
// categories - index, show
// books - index, show
// cart 
