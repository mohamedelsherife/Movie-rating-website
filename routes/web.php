<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CommentController as AdminCommentController;
use App\Http\Controllers\MovieController;
use App\Http\Controllers\SeriesController;
use App\Http\Controllers\User\AuthController;
use App\Http\Controllers\User\CommentController;
use App\Http\Controllers\User\CommunityController;
use App\Http\Controllers\User\FavoriteController;
use App\Http\Controllers\User\HomeController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\RatingController;
use App\Http\Controllers\User\TitleController;

/* ---------- User side ---------- */

Route::get('/', HomeController::class)->name('home');

// {type} is "movies" or "series"; {title} is the movie or series itself (see AppServiceProvider).
Route::where(['type' => 'movies|series', 'title' => '[0-9]+'])->group(function () {
    Route::get('/{type}', [TitleController::class, 'index'])->name('titles.index');
    Route::get('/{type}/{title}', [TitleController::class, 'show'])->name('titles.show');

    Route::middleware('auth')->group(function () {
        Route::put('/{type}/{title}/rating', [RatingController::class, 'update'])->name('ratings.update');
        Route::post('/{type}/{title}/comments', [CommentController::class, 'store'])->name('comments.store');
        Route::post('/{type}/{title}/favorite', [FavoriteController::class, 'store'])->name('favorites.store');
        Route::delete('/{type}/{title}/favorite', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    });
});

// Top reviewers and their public profiles.
Route::get('/community', [CommunityController::class, 'index'])->name('community.index');
Route::get('/community/{id}', [CommunityController::class, 'show'])->whereNumber('id')->name('community.show');

// Login and sign up: only for visitors who are not logged in yet.
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

    // Login or sign up with Google.
    Route::get('/auth/google/redirect', [AuthController::class, 'google'])->name('google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'googleCallback'])->name('google.callback');
});

// Personal pages: require a logged-in user.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/favorites', [FavoriteController::class, 'index'])->name('favorites.index');

    // CommentPolicy: only the author may edit or delete a comment.
    Route::put('/comments/{comment}', [CommentController::class, 'update'])->can('update', 'comment')->name('comments.update');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->can('delete', 'comment')->name('comments.destroy');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::put('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile/avatar', [ProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
});

/* ---------- Admin panel ---------- */

// Admin login: only for visitors who are not logged in yet.
Route::middleware('guest:admin')->group(function () {
    Route::get('/admin/login', [AdminController::class, 'loginForm'])->name('admin.login');
    Route::post('/admin/login', [AdminController::class, 'login'])->name('admin.login.submit');
});

// Every admin page requires a logged-in admin.
Route::middleware('auth:admin')->group(function () {
    Route::post('/admin/logout', [AdminController::class, 'logout'])->name('admin.logout');

    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');

    Route::resource('/admin/movies', MovieController::class)
        ->except(['show'])
        ->names('admin.movies');

    Route::resource('/admin/series', SeriesController::class)
        ->except(['show'])
        ->names('admin.series');

    // Comment moderation. CommentPolicy: admins may delete any comment, but not edit it.
    Route::get('/admin/comments', [AdminCommentController::class, 'index'])->name('admin.comments.index');
    Route::delete('/admin/comments/{comment}', [AdminCommentController::class, 'destroy'])
        ->can('delete', 'comment')->name('admin.comments.destroy');
});
