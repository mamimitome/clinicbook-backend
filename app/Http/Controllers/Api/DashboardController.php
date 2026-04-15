<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Reminder;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// ダッシュボードコントローラー（管理画面用）
// クリニックの集計データをまとめて返す
// clinic_idは必ず $request->user()->clinic_id から取得し、URLパラメータは使用しない
class DashboardController extends Controller
{
    /**
     * ダッシュボード用の集計データを取得する
     * GET /api/dashboard
     *
     * レスポンス:
     *   today_appointments:  今日の予約件数
     *   no_shows_this_week:  今週のノーショー件数
     *   sms_sent_this_month: 今月のSMS送信件数
     *   cancellations_today: 今日のキャンセル件数
     *   upcoming:            今日の予約一覧（doctor・patient付き）
     */
    public function index(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 基準時刻はAmerica/Torontoで計算し、DBクエリ用にUTCへ変換する
        $now = Carbon::now('America/Toronto');

        // 今日の範囲（America/Toronto）→ UTC
        $todayStart = $now->copy()->startOfDay()->utc();
        $todayEnd   = $now->copy()->endOfDay()->utc();

        // 今週の範囲（月曜始まり、America/Toronto）→ UTC
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY)->startOfDay()->utc();
        $weekEnd   = $now->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay()->utc();

        // 今月の範囲（America/Toronto）→ UTC
        $monthStart = $now->copy()->startOfMonth()->startOfDay()->utc();
        $monthEnd   = $now->copy()->endOfMonth()->endOfDay()->utc();

        // 今日の予約件数（キャンセル・ノーショー含む全ステータス）
        $todayAppointments = Appointment::where('clinic_id', $clinicId)
            ->whereBetween('appointment_at', [$todayStart, $todayEnd])
            ->count();

        // 今週のノーショー件数
        $noShowsThisWeek = Appointment::where('clinic_id', $clinicId)
            ->where('status', 'no_show')
            ->whereBetween('appointment_at', [$weekStart, $weekEnd])
            ->count();

        // 今月のSMS送信件数（remindersテーブルのsent_atで集計する）
        $smsSentThisMonth = Reminder::whereHas('appointment', function ($q) use ($clinicId) {
            $q->where('clinic_id', $clinicId);
        })
            ->where('type', 'sms')
            ->where('status', 'sent')
            ->whereBetween('sent_at', [$monthStart, $monthEnd])
            ->count();

        // 今日のキャンセル件数（cancelled_atで集計する）
        $cancellationsToday = Appointment::where('clinic_id', $clinicId)
            ->where('status', 'cancelled')
            ->whereBetween('cancelled_at', [$todayStart, $todayEnd])
            ->count();

        // 今日のこれからの予約一覧（cancelled・no_show除外、appointment_at昇順）
        $upcoming = Appointment::with(['doctor', 'patient'])
            ->where('clinic_id', $clinicId)
            ->whereBetween('appointment_at', [$todayStart, $todayEnd])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('appointment_at')
            ->get();

        return response()->json([
            'today_appointments'  => $todayAppointments,
            'no_shows_this_week'  => $noShowsThisWeek,
            'sms_sent_this_month' => $smsSentThisMonth,
            'cancellations_today' => $cancellationsToday,
            'upcoming'            => $upcoming,
        ]);
    }
}
