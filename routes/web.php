<?php

use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('test');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});


// ======== ADMIN ROUTES ========= // 
Route::middleware(['auth', 'is_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::resource('categories', AdminCategoryController::class)->names('categories');
    Route::resource('books', AdminBookController::class)->names('books');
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