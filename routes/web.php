<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\UserAuthController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OgpController;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;

Route::get('/', function () {
    return view('home');
})->name("home");

// ホーム（ログインなし）用: OGP画像の URL を返す。使いすぎ防止で、1分に10回まで
Route::get('/ogp', [OgpController::class, 'show'])
    ->middleware('throttle:10,1')
    ->name('ogp.show');

Route::controller(UserAuthController::class)->group(function () {
    Route::middleware('guest')->group(function () {
        // 登録ページ
        Route::get('/register', 'showRegister')
            ->name('register.form');
        // 登録保存
        Route::post('/register', 'storeRegister')
            ->middleware('throttle:3,1')
            ->name('register.store');
        // ログイン
        Route::get('/login', 'showLogin')
            ->name('user.login');
        // ログインポスト
        Route::post('/login', 'storeLogin')
            ->middleware('throttle:3,1')
            ->name('login.store');
    });

    Route::post('/logout', 'logout')->name('logout');
});

// メール認証関連のルート
Route::middleware('auth')->group(function () {
    // 「メールを確認してください」の案内画面
    Route::get('/email/verify', function () {
        return view('user.verify-email');
    })->name('verification.notice');

    // メール内のリンクを押したときの処理
    Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect()->route('user.dashboard');
    })->middleware('signed')->name('verification.verify');
});

// ユーザー管理画面
Route::controller(UserDashboardController::class)->group(function () {
    Route::middleware('auth')->group(function () {
        Route::get('/user/dashboard', 'index')
            ->name("user.dashboard");
    });
});

// サイト系
Route::controller(SiteController::class)->group(function () {
    Route::middleware('auth')->group(function () {
        Route::post('/sites', 'store')
            ->name('sites.store');
        Route::get('/sites/edit/{id}', 'edit')
            ->name('sites.edit');
        Route::patch('/sites/{id}/', 'update')
            ->name('sites.update');
        Route::delete('/sites/{id}', 'destroy')
            ->name('sites.destroy');
    });
});

// カテゴリ系
Route::controller(CategoryController::class)->group(function () {
    Route::middleware('auth')->group(function () {
        Route::get('/categories', 'index')
            ->name('categories.index');
        Route::post('/categories', 'store')
            ->name('categories.store');
        Route::delete('/categories/{id}', 'destroy')
            ->name('categories.destroy');

        Route::get('/categories/edit/{id}', 'edit')
            ->name('categories.edit');
        Route::patch('/categories/{id}', 'update')
            ->name('categories.update');
    });
});

Route::controller(AdminAuthController::class)->group(function () {
    // アドミンログインページ
    Route::get('admin/login', 'showLogin')->name('admin.login');
    // アドミンログインポスト
    Route::post('admin/login', 'storeLogin')
        ->middleware('throttle:3,1')
        ->name('admin.store');
    Route::post('admin/logout', 'logout')->name('admin.logout');

    // 登録ページ
    // Route::get(
    //     'admin/register',
    //     'showRegister'
    // )->name('admin.register');
    // アドミン登録用ポスト
    // Route::post(
    //     'admin/register',
    //     'storeRegister'
    // )->name('admin.register');
});

Route::controller(AdminDashboardController::class)->group(function () {
    Route::middleware('auth:admin')->group(function () {
        Route::get('/admin/dashboard', 'index')->name("admin.dashboard");
    });
});
