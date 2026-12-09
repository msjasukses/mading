<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DisplayController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

// Layar mading
Route::get('/', [DisplayController::class, 'index'])->name('display');
Route::get('/api/data', [DisplayController::class, 'data'])->name('display.data');
Route::get('/media/{sumber}/{path}', MediaController::class)->where('path', '.*')->name('media');

// Pengaturan
Route::get('/admin/login', [AdminController::class, 'loginForm'])->name('admin.login');
Route::post('/admin/login', [AdminController::class, 'login'])->middleware('throttle:10,1');
Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout');

Route::middleware('mading.admin')->group(function () {
    Route::get('/admin', [AdminController::class, 'index'])->name('admin');
    Route::post('/admin', [AdminController::class, 'simpan'])->name('admin.simpan');
    Route::post('/admin/video/hapus', [AdminController::class, 'hapusVideo'])->name('admin.video.hapus');
});
