<?php

use App\Http\Controllers\StudioResourceCommandController;
use App\Http\Controllers\StudioResourceController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('studio/resources')->name('studio.resources.')->group(function () {
    Route::get('/', [StudioResourceController::class, 'index'])->name('index');
    Route::get('/create/{kind?}', [StudioResourceController::class, 'create'])->name('create');
    Route::post('/', [StudioResourceCommandController::class, 'store'])->name('store');
    Route::get('/{resource}', [StudioResourceController::class, 'show'])->whereNumber('resource')->name('show');
    Route::get('/{resource}/edit', [StudioResourceController::class, 'edit'])->whereNumber('resource')->name('edit');
    Route::patch('/{resource}', [StudioResourceCommandController::class, 'update'])->whereNumber('resource')->name('update');
    Route::post('/{resource}/materials', [StudioResourceCommandController::class, 'attach'])->whereNumber('resource')->name('materials.store');
});
