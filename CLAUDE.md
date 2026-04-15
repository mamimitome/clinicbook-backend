# ClinicBook — バックエンド開発ガイド

## このプロジェクトについて

カナダの個人クリニック向け予約管理・リマインドSaaS。
Laravel 12 + Vue 3 で構築。

## 技術スタック

- Laravel 12 / MySQL 8.0
- 認証: Laravel Breeze（APIモード）+ Sanctum
- SMS: Twilio PHP SDK
- Mail: Laravel Mail + SendGrid
- 定期実行: Laravel Scheduler
- 決済: Stripe PHP SDK

## 絶対に守るルール

1. patients テーブルは必ず softDeletes() を使う（PIPEDA個人情報保護法）
2. SMS送信前に patient->sms_consent === true を確認する
3. メール送信前に patient->email_consent === true を確認する
4. clinic_id は $request->user()->clinic_id から取る（URLパラメータ不可）
5. 予約作成前に必ず二重予約チェックをする
6. cancellation_token は Str::random(32) で生成する
7. コントローラーは薄く。ビジネスロジックはServiceクラスに書く
8. すべてのコードに日本語コメントをつける
9. タイムゾーンは America/Toronto を使う

## ディレクトリ構成

app/
├── Http/Controllers/
│ ├── Api/ ← 管理画面API（auth:sanctumが必要）
│ └── Booking/ ← 患者向けAPI（認証不要）
├── Models/
├── Services/
│ ├── ReminderService.php
│ └── AvailabilityService.php
└── Console/Commands/
└── SendReminders.php

## テーブル一覧

1. clinics - クリニック基本情報
2. users - スタッフ・医師アカウント
3. doctors - 医師プロフィール
4. availability - 週次スケジュール
5. blocked_dates - 休診日
6. patients - 患者情報（softDeletes必須）
7. appointments - 予約本体
8. reminders - SMS・メール送信キュー
9. subscriptions - Stripe課金情報
10. reminder_settings - リマインド設定

## appointmentsのstatusの値

scheduled / confirmed / checked_in / completed / cancelled / no_show

## remindersのstatusの値

pending / sent / failed / skipped

## remindersのtriggerの値

booking_confirmation / 3_days_before / 1_day_before / 2_hours_before / no_show_followup

## 進捗メモ（作業のたびに更新）

- [x] Laravelセットアップ
- [x] MySQLデータベース作成
- [x] Laravel Breezeインストール
- [x] マイグレーション10テーブル作成
- [x] Eloquentモデル作成
- [x] AppointmentController
- [x] PatientController
- [x] DoctorController
- [x] AvailabilityController
- [x] ReminderController
- [x] DashboardController
- [x] AvailabilityService（getAvailableSlots実装済み）
- [x] ReminderService（スタブ・TODO実装予定）
- [x] BookingController（患者向け）
- [x] SubscriptionController（スタブ・TODO実装予定）
- [x] WebhookController（スタブ・TODO実装予定）
- [x] CheckRoleミドルウェア
- [x] APIルート定義（55本）
- [ ] SendReminders（Scheduler）
- [ ] ReminderService 本実装（Twilio SMS / SendGrid メール）
- [ ] Stripe連携（SubscriptionController / WebhookController）
