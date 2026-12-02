<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\Editor\AuthController;
use App\Http\Controllers\Editor\EditorController;
use App\Http\Controllers\Editor\MediaController;
use Illuminate\Support\Facades\Route;

Route::controller(BlogController::class)->group(function () {
    Route::get('/', 'index')->name('home');
    Route::get('/pagina/{page}', 'index')->whereNumber('page')->name('home.page');

    Route::get('/posts/{slug}', 'show')->where('slug', '[a-z0-9-]+')->name('posts.show');

    Route::get('/tags', 'tags')->name('tags.index');
    Route::get('/tags/{tag}', 'tag')->where('tag', '[a-z0-9-]+')->name('tags.show');

    Route::get('/feed.xml', 'feed')->name('feed');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/robots.txt', 'robots')->name('robots');

    // Páginas avulsas em content/pages (ex.: /sobre). Fica por último.
    Route::get('/{slug}', 'page')->where('slug', '[a-z0-9-]+')->name('pages.show');
});

/*
 * Editor: área dinâmica do Laravel. Tem sessão, CSRF e escrita no banco.
 * Nunca participa do blog:build e por isso não vai para o dist/.
 */
Route::prefix('editor')->name('editor.')->middleware('editor')->group(function () {
    Route::get('unlock', [AuthController::class, 'show'])->name('unlock');
    Route::post('unlock', [AuthController::class, 'unlock'])->name('unlock.store');
    Route::post('lock', [AuthController::class, 'lock'])->name('lock');

    Route::middleware('editor.access')->group(function () {
        Route::get('posts', [EditorController::class, 'index'])->name('posts.index');
        Route::get('posts/create', [EditorController::class, 'create'])->name('posts.create');
        Route::post('posts', [EditorController::class, 'store'])->name('posts.store');
        Route::post('posts/preview', [EditorController::class, 'preview'])->name('posts.preview');
        Route::get('posts/{post}/edit', [EditorController::class, 'edit'])->name('posts.edit');
        Route::put('posts/{post}', [EditorController::class, 'update'])->name('posts.update');
        Route::delete('posts/{post}', [EditorController::class, 'destroy'])->name('posts.destroy');
        Route::post('media', [MediaController::class, 'store'])->name('media.store');
    });
});
