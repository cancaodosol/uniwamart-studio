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
    Route::put('/{resource}/progress', [StudioResourceCommandController::class, 'recordProgress'])->whereNumber('resource')->name('progress.update');
    Route::put('/{resource}/recording-wait', [StudioResourceCommandController::class, 'recordRecordingWait'])->whereNumber('resource')->name('recording-wait.update');
    Route::put('/{resource}/publication', [StudioResourceCommandController::class, 'recordPublication'])->whereNumber('resource')->name('publication.update');
    Route::put('/{resource}/assignments/{stage}', [StudioResourceCommandController::class, 'recordAssignees'])->whereNumber('resource')->name('assignments.update');
});
