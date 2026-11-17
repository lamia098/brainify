<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AppShellController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignerController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PhoneAuthController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\TikTokController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\XController;
use Illuminate\Support\Facades\Route;

// ---- public site ----
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/terms', [PageController::class, 'terms'])->name('terms');
Route::get('/pricing', [BillingController::class, 'pricing'])->name('pricing');

// ---- installed app (PWA): brand splash first ----
Route::get('/app', [AppShellController::class, 'splash'])->name('app.splash');
Route::get('/offline', [AppShellController::class, 'offline'])->name('app.offline');

// ---- guests: sign in / sign up / password reset ----
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1');
    // phone + SMS code
    Route::post('/login/phone', [PhoneAuthController::class, 'send'])->name('phone.send')->middleware('throttle:10,1');
    Route::post('/login/phone/verify', [PhoneAuthController::class, 'verify'])->name('phone.verify')->middleware('throttle:15,1');
    Route::post('/login/phone/change', [PhoneAuthController::class, 'change'])->name('phone.change');
    Route::get('/welcome/profile', [PhoneAuthController::class, 'showProfile'])->name('auth.profile');
    Route::post('/welcome/profile', [PhoneAuthController::class, 'storeProfile'])->name('auth.profile.store');

    // Google / Apple
    Route::get('/auth/{provider}', [SocialAuthController::class, 'redirect'])->name('social.redirect')->whereIn('provider', ['google', 'apple']);
    Route::match(['get', 'post'], '/auth/{provider}/callback', [SocialAuthController::class, 'callback'])->name('social.callback')->whereIn('provider', ['google', 'apple']);

    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendReset'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->name('password.update');
});

// ---- signed-in app ----
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/welcome', [AuthController::class, 'welcome'])->name('welcome');
    Route::post('/onboarding/done', [AppShellController::class, 'onboarded'])->name('onboarding.done');
    Route::post('/onboarding/restart', [AppShellController::class, 'restartTour'])->name('onboarding.restart');
    Route::get('/status', [PageController::class, 'status'])->name('status');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/studio', [StudioController::class, 'index'])->name('studio.index');
    Route::post('/studio/post', [StudioController::class, 'post'])->name('studio.post')->middleware('throttle:20,1');
    Route::post('/studio/multi', [StudioController::class, 'multi'])->name('studio.multi')->middleware('throttle:10,1');
    Route::post('/studio/refine', [StudioController::class, 'refine'])->name('studio.refine')->middleware('throttle:30,1');

    Route::get('/planner', [PlannerController::class, 'index'])->name('planner.index');
    Route::post('/planner', [PlannerController::class, 'generate'])->name('planner.generate')->middleware('throttle:10,1');
    Route::patch('/planner/{plan}', [PlannerController::class, 'status'])->name('planner.status');
    Route::delete('/planner/{plan}', [PlannerController::class, 'destroy'])->name('planner.destroy');

    Route::get('/library', [LibraryController::class, 'index'])->name('library.index');
    Route::patch('/library/{content}/favorite', [LibraryController::class, 'favorite'])->name('library.favorite');
    Route::delete('/library/{content}', [LibraryController::class, 'destroy'])->name('library.destroy');

    Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
    Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
    Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
    Route::delete('/brands/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
    Route::post('/brands/{brand}/use', [BrandController::class, 'use'])->name('brands.use');

    // Video review + publishing (TikTok, X; Snapchat via download)
    Route::get('/tiktok/connect', [TikTokController::class, 'connect'])->name('tiktok.connect');
    Route::get('/tiktok/callback', [TikTokController::class, 'callback'])->name('tiktok.callback');
    Route::delete('/tiktok', [TikTokController::class, 'disconnect'])->name('tiktok.disconnect');
    Route::get('/x/connect', [XController::class, 'connect'])->name('x.connect');
    Route::get('/x/callback', [XController::class, 'callback'])->name('x.callback');
    Route::delete('/x', [XController::class, 'disconnect'])->name('x.disconnect');

    Route::get('/videos', [VideoController::class, 'index'])->name('videos.index');
    Route::post('/videos', [VideoController::class, 'store'])->name('videos.store')->middleware('throttle:20,1');
    Route::get('/videos/{video}', [VideoController::class, 'show'])->name('videos.show');
    Route::post('/videos/{video}/review', [VideoController::class, 'review'])->name('videos.review')->middleware('throttle:10,1');
    Route::put('/videos/{video}/caption', [VideoController::class, 'updateCaption'])->name('videos.caption');
    Route::post('/videos/{video}/publish', [VideoController::class, 'publish'])->name('videos.publish')->middleware('throttle:6,1');
    Route::get('/videos/{video}/status', [VideoController::class, 'status'])->name('videos.status');
    Route::get('/videos/{video}/file', [VideoController::class, 'stream'])->name('videos.file');
    Route::delete('/videos/{video}', [VideoController::class, 'destroy'])->name('videos.destroy');

    // Designer: post designs, motion graphics, Sora videos
    Route::get('/designer', [DesignerController::class, 'index'])->name('designer.index');
    Route::post('/designer/design', [DesignerController::class, 'design'])->name('designer.design')->middleware('throttle:10,1');
    Route::post('/designer/motion', [DesignerController::class, 'motion'])->name('designer.motion')->middleware('throttle:10,1');
    Route::post('/designer/sora', [DesignerController::class, 'sora'])->name('designer.sora')->middleware('throttle:4,1');
    Route::get('/designer/{design}/status', [DesignerController::class, 'status'])->name('designer.status')->middleware('throttle:60,1');
    Route::get('/designer/{design}/{which}', [DesignerController::class, 'file'])->name('designer.file')->whereIn('which', ['image', 'video']);
    Route::delete('/designer/{design}', [DesignerController::class, 'destroy'])->name('designer.destroy');

    // Subscriptions (Moyasar)
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::get('/billing/checkout/{plan}/{period}', [BillingController::class, 'checkout'])->name('billing.checkout')->middleware('throttle:20,1');
    Route::get('/billing/callback', [BillingController::class, 'callback'])->name('billing.callback')->middleware('throttle:20,1');

    Route::get('/account', [AccountController::class, 'edit'])->name('account');
    Route::put('/account/preferences', [AccountController::class, 'updatePreferences'])->name('account.preferences');
    Route::put('/account', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->name('account.password');
    Route::delete('/account', [AccountController::class, 'destroy'])->name('account.destroy');
});
