<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Consolidated Auth Routes for Profile
Route::middleware('auth')->group(function () {
    // Original user routes
    Route::get('/profile', [ProfileController::class,'index'])->name('profile.view');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // New CSV routes
    Route::post('/profile/upload-csv', [ProfileController::class, 'uploadCsv'])->name('profile.upload.csv');
    Route::get('/profile/download-csv', [ProfileController::class, 'downloadCsv'])->name('profile.download.csv');

    Route::get('/products', function () {
        return view('products.index');
    })->name('product.index');
});

require __DIR__.'/auth.php';