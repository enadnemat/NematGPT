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


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->controller(\App\Http\Controllers\ChatGPTController::class)->group(function () {
    Route::get('/dashboard/{id?}', 'index')->whereNumber('id')->name('dashboard');
    Route::post('/chatgpt/ask', 'ask')->middleware('throttle:20,1')->name('chatgpt.ask');
    Route::patch('/chats/{id}', 'update')->whereNumber('id')->name('chat.update');
    Route::delete('/chats/{id}', 'destroy')->whereNumber('id')->name('chat.delete');
    Route::get('/chats/{id}/export', 'export')->whereNumber('id')->name('chat.export');
});

require __DIR__.'/auth.php';
