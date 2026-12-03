<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StudioResourceCommandController;
use App\Http\Controllers\StudioResourceController;
use App\Http\Controllers\StudioResourceFileController;
use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Studio はファイルを含めて進捗管理者だけが使える。未ログインはログイン画面へ、権限がなければ 403。
Route::prefix('studio/resources')->name('studio.resources.')
    ->middleware(['auth', 'can:'.AppServiceProvider::MANAGE_STUDIO])
    ->group(function () {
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
        Route::post('/{resource}/files', [StudioResourceCommandController::class, 'attachFiles'])->whereNumber('resource')->name('files.store');
        Route::get('/{resource}/files/{file}', [StudioResourceFileController::class, 'show'])->whereNumber('resource')->whereUuid('file')->name('files.show');
    });

require __DIR__.'/auth.php';
