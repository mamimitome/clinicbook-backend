<?php

// =====================================================================
// ClinicBook API ルート定義
// このファイルの全ルートは /api プレフィックス付きで登録される
// 例: Route::get('/booking/...') → GET /api/booking/...
// =====================================================================

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\WebhookController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Booking\BookingAppointmentController;
use App\Http\Controllers\Booking\BookingAvailabilityController;
use App\Http\Controllers\Booking\BookingClinicController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// =====================================================================
// グループ1: 患者向け予約ページ（認証不要）
// prefix: /api/booking
// =====================================================================
Route::prefix('booking')->group(function () {

    // クリニック情報をスラッグで取得する（予約ページの初期表示に使用）
    Route::get('/clinic/{slug}', [BookingClinicController::class, 'show']);

    // クリニックに所属する医師一覧を取得する
    Route::get('/clinic/{slug}/doctors', [BookingClinicController::class, 'doctors']);

    // 指定した医師・日付の予約可能な空き枠を取得する
    Route::get('/availability/{doctorId}/{date}', [BookingAvailabilityController::class, 'slots']);

    // 患者本人が予約を作成する（二重予約チェック・cancellation_token生成を含む）
    Route::post('/appointments', [BookingAppointmentController::class, 'store']);

    // cancellation_token で予約内容を確認する
    Route::get('/appointments/{token}', [BookingAppointmentController::class, 'show']);

    // cancellation_token でキャンセルする
    Route::patch('/appointments/{token}/cancel', [BookingAppointmentController::class, 'cancel']);

    // cancellation_token で日時変更する
    Route::patch('/appointments/{token}/reschedule', [BookingAppointmentController::class, 'reschedule']);
});

// =====================================================================
// グループ2: 認証関連
// prefix: /api/auth
// =====================================================================
Route::prefix('auth')->group(function () {

    // スタッフログイン（メールアドレス・パスワード認証）
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('guest')
        ->name('api.login');

    // ログアウト（Sanctumトークンを削除する）
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
        ->middleware('auth:sanctum')
        ->name('api.logout');

    // ログイン中のユーザー情報を取得する（clinic_idの確認にも使用する）
    Route::get('/me', function (Request $request) {
        return $request->user()->load('clinic');
    })->middleware('auth:sanctum')->name('api.me');
});

// =====================================================================
// グループ3: 管理画面API（認証必須）
// middleware: auth:sanctum
// =====================================================================
Route::middleware('auth:sanctum')->group(function () {

    // ダッシュボード（本日の予約数・患者数などの集計データを返す）
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // ------------------------------------------------------------------
    // 予約管理 prefix: /api/appointments
    // ------------------------------------------------------------------
    Route::prefix('appointments')->group(function () {

        // 予約一覧（クエリパラメータ: ?date=&doctor_id=&status=）
        Route::get('/', [AppointmentController::class, 'index']);

        // 週表示用予約一覧（クエリパラメータ: ?start=&doctor_id=）
        Route::get('/week', [AppointmentController::class, 'week']);

        // 新規予約作成（二重予約チェック・cancellation_token生成を含む）
        Route::post('/', [AppointmentController::class, 'store']);

        // 予約詳細取得
        Route::get('/{id}', [AppointmentController::class, 'show']);

        // 予約情報更新
        Route::patch('/{id}', [AppointmentController::class, 'update']);

        // 予約キャンセル（cancelled_at・cancelled_byを記録する）
        Route::patch('/{id}/cancel', [AppointmentController::class, 'cancel']);

        // ノーショー記録（無断キャンセルとしてステータスを更新する）
        Route::patch('/{id}/no-show', [AppointmentController::class, 'noShow']);

        // チェックイン（来院確認・ステータスをchecked_inに更新する）
        Route::patch('/{id}/check-in', [AppointmentController::class, 'checkIn']);
    });

    // ------------------------------------------------------------------
    // 患者管理 prefix: /api/patients
    // ------------------------------------------------------------------
    Route::prefix('patients')->group(function () {

        // 患者一覧（クエリパラメータ: ?search= で名前・メールアドレス検索）
        Route::get('/', [PatientController::class, 'index']);

        // 患者新規登録
        Route::post('/', [PatientController::class, 'store']);

        // 患者詳細取得
        Route::get('/{id}', [PatientController::class, 'show']);

        // 患者情報更新
        Route::patch('/{id}', [PatientController::class, 'update']);

        // 患者削除（PIPEDA準拠の論理削除・物理削除は禁止）
        Route::delete('/{id}', [PatientController::class, 'destroy']);

        // 患者の予約履歴一覧取得
        Route::get('/{id}/appointments', [PatientController::class, 'appointments']);
    });

    // ------------------------------------------------------------------
    // 医師管理 prefix: /api/doctors
    // ------------------------------------------------------------------
    Route::prefix('doctors')->group(function () {

        // 医師一覧取得
        Route::get('/', [DoctorController::class, 'index']);

        // 医師新規登録（adminのみ実行可能）
        Route::post('/', [DoctorController::class, 'store'])
            ->middleware('role:admin');

        // 医師詳細取得
        Route::get('/{id}', [DoctorController::class, 'show']);

        // 医師情報更新（adminのみ実行可能）
        Route::patch('/{id}', [DoctorController::class, 'update'])
            ->middleware('role:admin');
    });

    // ------------------------------------------------------------------
    // 予約枠管理 prefix: /api/availability
    // ------------------------------------------------------------------
    Route::prefix('availability')->group(function () {

        // 指定した医師の週次スケジュール一覧を取得する
        Route::get('/doctor/{doctorId}', [AvailabilityController::class, 'show']);

        // 指定した医師の週次スケジュールを一括保存する（差分更新）
        Route::put('/doctor/{doctorId}', [AvailabilityController::class, 'save']);

        // 休診日一覧を取得する
        Route::get('/blocked', [AvailabilityController::class, 'blockedDates']);

        // 休診日を追加する
        Route::post('/blocked', [AvailabilityController::class, 'addBlockedDate']);

        // 指定した休診日を削除する
        Route::delete('/blocked/{id}', [AvailabilityController::class, 'removeBlockedDate']);
    });

    // ------------------------------------------------------------------
    // リマインド管理 prefix: /api/reminders
    // ------------------------------------------------------------------
    Route::prefix('reminders')->group(function () {

        // リマインド送信設定を取得する（1クリニック1設定）
        Route::get('/settings', [ReminderController::class, 'settings']);

        // リマインド送信設定を更新する
        Route::patch('/settings', [ReminderController::class, 'updateSettings']);

        // SMS・メールの送信履歴一覧を取得する
        Route::get('/logs', [ReminderController::class, 'logs']);

        // 指定した予約のリマインドを手動送信する
        Route::post('/send/{appointmentId}', [ReminderController::class, 'send']);
    });

    // ------------------------------------------------------------------
    // 課金・サブスクリプション管理 prefix: /api/subscription
    // ------------------------------------------------------------------
    Route::prefix('subscription')->group(function () {

        // 現在の契約プランと利用状況を取得する
        Route::get('/', [SubscriptionController::class, 'show']);

        // Stripeチェックアウトセッションを作成する（新規登録・プラン変更に使用）
        Route::post('/checkout', [SubscriptionController::class, 'checkout']);

        // 契約プランを変更する
        Route::patch('/plan', [SubscriptionController::class, 'changePlan']);

        // サブスクリプションを解約する
        Route::delete('/', [SubscriptionController::class, 'cancel']);
    });
});

// =====================================================================
// グループ4: Stripe Webhook（認証不要・署名検証はコントローラー内で実施）
// POST /api/webhooks/stripe
// =====================================================================
Route::post('/webhooks/stripe', [WebhookController::class, 'stripe']);
