<?php

use App\Http\Controllers\Api\BookController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/health', static fn (): JsonResponse => response()->json(['status' => 'ok']))
    ->name('api.health');

Route::get('/books', [BookController::class, 'index'])->name('api.books.index');
Route::get('/books/{book}', [BookController::class, 'show'])
    ->whereNumber('book')
    ->name('api.books.show');
Route::post('/books', [BookController::class, 'store'])->name('api.books.store');
Route::put('/books/{book}', [BookController::class, 'update'])
    ->whereNumber('book')
    ->name('api.books.update');
Route::delete('/books/{book}', [BookController::class, 'destroy'])
    ->whereNumber('book')
    ->name('api.books.destroy');
