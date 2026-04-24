<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProductController; // Menggunakan controller yang baru
use App\Http\Controllers\Api\AuthController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});


Route::prefix('auth')->name('auth.')->group(function(){
    Route::post('register', [AuthController::class, 'register'])->name('register');
    Route::post('login', [AuthController::class, 'login'])->name('login');



    Route::middleware('jwt')->group(function(){
        Route::get('profile', [AuthController::class, 'profile'])->name('profile');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::post('refresh', [AuthController::class, 'refresh'])->name('refresh');
    });
});



Route::middleware('jwt')->group(function () {
    Route::post('/products/import', [ProductController::class, 'import']);
    Route::get('/products/export/{format}', [ProductController::class, 'export']);
    Route::apiResource('products', ProductController::class);
});


Route::middleware(['jwt', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', function () {
        $data = [
            'total_user' => \App\Models\User::where('role', 'user')->count(),
            'total_product' => \App\Models\Product::count(),
        ];
        return \App\Helpers\ApiResponseHelper::success($data, 'Admin dashboard data retrieved successfully.');
    });


    Route::apiResource('users', \App\Http\Controllers\Admin\UserController::class);
    Route::get('/users/export/excel', [\App\Http\Controllers\Admin\UserController::class, 'exportExcel']);
    Route::get('/users/export/pdf', [\App\Http\Controllers\Admin\UserController::class, 'exportPdf']);
    Route::post('/users/import/excel', [\App\Http\Controllers\Admin\UserController::class, 'importExcel']);
});






