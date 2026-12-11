<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\ArticleCompareController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CommentController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaController as AdminMediaController;
use App\Http\Controllers\Admin\PreviewTokenController;
use App\Http\Controllers\Admin\SeriesController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\ArticleUnlockController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\PreviewController;
use App\Http\Controllers\PublicCommentController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/category/{category:slug}', [ArchiveController::class, 'category'])->name('category.show');
Route::get('/tag/{tag:slug}', [ArchiveController::class, 'tag'])->name('tag.show');
Route::get('/series/{series:slug}', [ArchiveController::class, 'series'])->name('series.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/feed', [FeedController::class, 'index'])->name('feed');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/media/{media:uuid}', [MediaController::class, 'show'])->name('media.show');

/*
 * Signed preview links: read-only, revocable, no login. Registered before the
 * catch-all so /preview/... never falls through to article path resolution.
 */
Route::get('/preview/{token}', [PreviewController::class, 'show'])
    ->where('token', '[A-Za-z0-9]{32,64}')
    ->name('preview.show');

Route::post('/articles/{article}/comments', [PublicCommentController::class, 'store'])
    ->name('comments.store');

Route::post('/posts/{article}/unlock', [ArticleUnlockController::class, 'store'])
    ->name('article.unlock');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
 * Writers: admins and invited authors. Every list below must be scoped to the
 * signed-in user unless they are an admin.
 */
Route::middleware(['auth', 'writer'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/account', [AccountController::class, 'show'])->name('account.show');
        Route::patch('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');

        Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
        Route::get('/articles/create', [ArticleController::class, 'create'])->name('articles.create');
        Route::post('/articles', [ArticleController::class, 'store'])->name('articles.store');
        Route::get('/articles/{article}/edit', [ArticleController::class, 'edit'])->name('articles.edit');
        Route::patch('/articles/{article}/draft', [ArticleController::class, 'updateDraft'])->name('articles.draft');
        Route::get('/articles/{article}/preview', [ArticleController::class, 'preview'])->name('articles.preview');
        Route::get('/articles/{article}/versions', [ArticleController::class, 'versions'])->name('articles.versions');
        Route::post('/articles/{article}/versions/{version}/restore', [ArticleController::class, 'restoreVersion'])->name('articles.versions.restore');

        Route::get('/articles/{article}/compare', [ArticleCompareController::class, 'show'])->name('articles.compare');

        Route::post('/articles/{article}/preview-tokens', [PreviewTokenController::class, 'store'])->name('articles.preview-tokens.store');
        Route::delete('/articles/{article}/preview-tokens/{previewToken}', [PreviewTokenController::class, 'destroy'])->name('articles.preview-tokens.destroy');
        Route::match(['post', 'patch'], '/articles/{article}/publish', [ArticleController::class, 'publish'])->name('articles.publish');
        Route::post('/articles/{article}/unpublish', [ArticleController::class, 'unpublish'])->name('articles.unpublish');
        Route::match(['post', 'patch'], '/articles/{article}/schedule', [ArticleController::class, 'schedule'])->name('articles.schedule');
        Route::match(['post', 'patch'], '/articles/{article}/schedule/cancel', [ArticleController::class, 'cancelSchedule'])->name('articles.schedule.cancel');

        Route::get('/media', [AdminMediaController::class, 'index'])->name('media.index');
        Route::post('/media', [AdminMediaController::class, 'store'])->name('media.store');
        Route::delete('/media/{media}', [AdminMediaController::class, 'destroy'])->name('media.destroy');

        Route::get('/comments', [CommentController::class, 'index'])->name('comments.index');
        Route::post('/comments/{comment}/approve', [CommentController::class, 'approve'])->name('comments.approve');
        Route::post('/comments/{comment}/spam', [CommentController::class, 'spam'])->name('comments.spam');
        Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    });

/*
 * Admin-only: site organization and accounts.
 */
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::patch('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::get('/tags', [TagController::class, 'index'])->name('tags.index');
        Route::post('/tags', [TagController::class, 'store'])->name('tags.store');
        Route::patch('/tags/{tag}', [TagController::class, 'update'])->name('tags.update');
        Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->name('tags.destroy');

        Route::get('/series', [SeriesController::class, 'index'])->name('series.index');
        Route::post('/series', [SeriesController::class, 'store'])->name('series.store');
        Route::patch('/series/{series}', [SeriesController::class, 'update'])->name('series.update');
        Route::delete('/series/{series}', [SeriesController::class, 'destroy'])->name('series.destroy');
    });

Route::get('/{path}', [HomeController::class, 'show'])
    ->where('path', '.*')
    ->name('public.resolve');