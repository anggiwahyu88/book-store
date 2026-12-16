<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;



Route::controller(AuthController::class)->group(function () {
    Route::get('/login', 'login');
    Route::post('/login', 'loginAction');
    Route::get('/register', 'register');
    Route::post('/register', 'registerAction');
    Route::post('/logout', 'logout');
});
Route::get('/', [BookController::class, 'index']);

Route::middleware('auth:publisher')
    ->controller(BookController::class)
    ->group(function () {
        Route::get('/book', 'show');
        Route::post('/book', 'create');
        Route::post('/book/delete', 'delete');
        Route::get('/book/upload', 'upload');
        Route::get('/book/{id}', 'update');
        Route::post('/book/{id}', 'updateAction');
    });

Route::middleware('auth:member')
    ->controller(TransactionController::class)
    ->group(function () {
        Route::get('/koleksi', 'koleksi');
        Route::post('/transaction/succses', 'transactionSuccses');
    });