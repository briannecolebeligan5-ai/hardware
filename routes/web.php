<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\CustomerAddressController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\StoreController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', [StoreController::class, 'index'])->name('home');

<<<<<<< HEAD
Route::middleware('auth')->group(function () {
=======
Route::middleware(['auth', 'verified'])->group(function () {
>>>>>>> 2f69df1bd05cb22bbc35f51210491c91039f0121
    Route::get('dashboard', function (Request $request) {
        if ($request->user()?->is_admin) {
            return to_route('admin.dashboard');
        }

        return Inertia::render('Dashboard');
    })->name('dashboard');
});

Route::middleware('auth')->group(function () {
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('orders.store');
    Route::resource('addresses', CustomerAddressController::class)
        ->only(['store', 'update', 'destroy']);
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', AdminDashboardController::class)->name('dashboard');
    Route::get('/products', [AdminProductController::class, 'index'])->name('products.index');
    Route::post('/products', [AdminProductController::class, 'store'])->name('products.store');
    Route::patch('/products/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
});

require __DIR__.'/settings.php';
<<<<<<< HEAD

=======
>>>>>>> 2f69df1bd05cb22bbc35f51210491c91039f0121
