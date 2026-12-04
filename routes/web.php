<?php

use App\Http\Controllers\CheckinController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisclaimerController;
use App\Http\Controllers\FormsImportController;
use App\Http\Controllers\GuestRegistrationController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberPlanController;
use App\Http\Controllers\MemberRegistrationController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QRController;
use App\Http\Controllers\SalesReportController;
use App\Http\Controllers\SponsorController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\VisitController;
use App\Http\Middleware\EnsureGuestFormOpened;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// 認証されたスタッフだけが見れる画面
Route::middleware('auth')->group(function () {
    // ダッシュボード
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 【スタッフ側・要ログイン】QRを表示する画面
    Route::get('/members/register-qr', [QRController::class, 'show'])->name('members.register_qr');

    // 会員情報
    // 登録（store）だけは二度押し対策で別に定義する：同じセッションの2回目は1回目が終わるまで待たせる（->block）。
    // 1回目でセッションの入力内容が消えるので、2回目は会員を作らない
    Route::post('members', [MemberController::class, 'store'])->name('members.store')->block(10, 10);
    // 会員の削除はまだ作っていない（中身のない destroy を外す）
    Route::resource('members', MemberController::class)->except(['store', 'destroy']);

    // 会員の新規登録（店員が行う）
    Route::post('members/confirm', [MemberController::class, 'confirm'])->name('members.confirm');

    // 会員の新規登録
    Route::get('members/{member}/register', [MemberRegistrationController::class, 'create'])->name('members.register');

    // 会員の情報変更
    Route::post('members/{member}/register', [MemberRegistrationController::class, 'store'])->name('members.register.store');

    // 会員のプラン変更
    Route::post('members/{member}/plans', [MemberPlanController::class, 'store'])->name('members.plans.store');

    // 期間パスの継続（同じパスで次の期間を作る）
    Route::post('members/{member}/plans/renew', [MemberPlanController::class, 'renew'])->name('members.plans.renew')->block(10, 10);

    // 来退店受付
    Route::post('/checkin/search', [VisitController::class, 'search'])->name('visits.search');

    // 在店中画面との結合
    Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
    Route::patch('/visits/{visit}/checkout', [VisitController::class, 'checkout'])->name('visits.checkout');

    // 今日の来退店
    Route::get('visits/today', [VisitController::class, 'today'])->name('visits.today');

    // 入退店管理
    // 入退店管理画面
    Route::get('/checkin', [CheckinController::class, 'index'])->name('checkin.index');
    Route::post('/checkin', [CheckinController::class, 'process'])->name('checkin.process');

    // お知らせ画面表示
    Route::resource('notices', NoticeController::class)->except(['show']);

    // ログイン中のスタッフが自分のパスワードを変更するため
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');

    // スタッフ管理(管理者のみ使用可能)
    Route::middleware('can:admin')->group(function () {
        // 業務の集計
        Route::get('sales', [SalesReportController::class, 'index'])->name('sales.index');
        Route::get('sales/details', [SalesReportController::class, 'details'])->name('sales.details');

        // 削除スタッフの一覧・復活
        Route::get('staffs/trashed', [StaffController::class, 'trashed'])->name('staffs.trashed');
        Route::patch('staffs/{id}/restore', [StaffController::class, 'restore'])->name('staffs.restore');
        Route::delete('staffs/{id}/force', [StaffController::class, 'forceDelete'])->name('staffs.force-delete');
        Route::resource('staffs', StaffController::class)->except(['show']);

        // 免責事項の編集
        Route::get('disclaimer/show', [DisclaimerController::class, 'show'])->name('disclaimer.show');
        Route::get('disclaimer/edit', [DisclaimerController::class, 'edit'])->name('disclaimer.edit');
        Route::put('disclaimer/{disclaimer}', [DisclaimerController::class, 'update'])->name('disclaimer.update');

        // 料金表の管理
        Route::get('plans', [PlanController::class, 'index'])->name('plans.index');
        Route::get('plans/{plan}/edit', [PlanController::class, 'edit'])->name('plans.edit');
        Route::put('plans/{plan}', [PlanController::class, 'update'])->name('plans.update');

        // スポンサーの広告管理画面
        Route::post('sponsors/{sponsor}/move', [SponsorController::class, 'move'])->name('sponsors.move'); // 一覧の ↑↓ ボタン
        Route::resource('sponsors', SponsorController::class)->except(['show']);

        // Microsoft Forms の会員データ取り込み
        // ※ members/import にすると members/{member}（会員詳細）に先に一致するため、別の URL にしている
        Route::get('forms-import', [FormsImportController::class, 'create'])->name('forms-import.create');
        Route::post('forms-import', [FormsImportController::class, 'store'])->name('forms-import.store');
        Route::post('forms-import/confirm', [FormsImportController::class, 'confirm'])->name('forms-import.confirm');
        Route::delete('forms-import/pending', [FormsImportController::class, 'cancel'])->name('forms-import.cancel');
    });
});

// お客さん登録用（authグループの外（公開））
// 同じ端末（IP）からは1分に20回まで（いたずらで大量に送られないように）
Route::middleware('throttle:20,1')->group(function () {
    // フォーム：QR の署名付き URL からだけ開ける。開いたことをセッションに記録する
    Route::get('/register/guest', [GuestRegistrationController::class, 'create'])->name('register.guest.form')->middleware('signed');

    // 確認・保存：QR からフォームを開いた人だけ（EnsureGuestFormOpened）
    Route::middleware(EnsureGuestFormOpened::class)->group(function () {
        Route::post('/register/guest/confirm', [GuestRegistrationController::class, 'confirm'])->name('register.guest.confirm');
        // 二度押し対策：同じセッションの2回目は1回目が終わるまで待たせる（1回目で入力内容が消えるので、2回目は登録しない）
        Route::post('/register/guest/store', [GuestRegistrationController::class, 'store'])->name('register.guest.store')->block(10, 10);
    });

    // 完了画面（complete）
    Route::get('/register/guest/complete', [GuestRegistrationController::class, 'complete'])->name('register.guest.complete');

    // セッション切れ案内（公開・保護なし）
    Route::get('/register/guest/expired', [GuestRegistrationController::class, 'expired'])->name('register.guest.expired');
});

require __DIR__.'/auth.php';
