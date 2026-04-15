<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Reminder;
use App\Models\ReminderSetting;
use App\Services\ReminderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// リマインド管理コントローラー（管理画面用）
// clinic_idは必ず $request->user()->clinic_id から取得し、URLパラメータは使用しない
class ReminderController extends Controller
{
    /**
     * ReminderServiceをコンストラクタで依存注入する
     */
    public function __construct(
        private readonly ReminderService $reminderService,
    ) {}

    /**
     * リマインド送信設定を取得する
     * GET /api/reminders/settings
     * レコードがない場合はDB列のデフォルト値で新規作成して返す
     */
    public function getSettings(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // レコードがなければデフォルト値で新規作成する（1クリニック1設定）
        $settings = ReminderSetting::firstOrCreate(
            ['clinic_id' => $clinicId],
            [
                'send_booking_confirmation_sms'   => true,
                'send_booking_confirmation_email' => true,
                'send_3_days_before_email'        => true,
                'send_1_day_before_sms'           => true,
                'send_2_hours_before_sms'         => true,
                'send_noshow_followup_email'      => false,
                'day_before_reminder_hour'        => 18,
                'sms_sender_name'                 => 'Clinic',
            ]
        );

        return response()->json($settings);
    }

    /**
     * リマインド送信設定を更新する
     * PATCH /api/reminders/settings
     * 各リマインドのON/OFFトグルと送信時刻・送信者名を更新する
     */
    public function updateSettings(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // バリデーション（すべて任意項目）
        $validated = $request->validate([
            'send_booking_confirmation_sms'   => ['sometimes', 'boolean'],
            'send_booking_confirmation_email' => ['sometimes', 'boolean'],
            'send_3_days_before_email'        => ['sometimes', 'boolean'],
            'send_1_day_before_sms'           => ['sometimes', 'boolean'],
            'send_2_hours_before_sms'         => ['sometimes', 'boolean'],
            'send_noshow_followup_email'      => ['sometimes', 'boolean'],
            'day_before_reminder_hour'        => ['sometimes', 'integer', 'between:0,23'],
            'sms_sender_name'                 => ['sometimes', 'string', 'max:11'], // Twilio送信者名の上限
        ]);

        // レコードがなければデフォルト値で作成してから更新する
        $settings = ReminderSetting::firstOrCreate(['clinic_id' => $clinicId]);
        $settings->update($validated);

        return response()->json($settings->fresh());
    }

    /**
     * SMS・メールの送信履歴一覧を取得する
     * GET /api/reminders/logs
     * クエリパラメータ:
     *   ?appointment_id= 予約IDでフィルタ
     *   ?status=         ステータスでフィルタ（pending/sent/failed/skipped）
     */
    public function logs(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $query = Reminder::whereHas('appointment', function ($q) use ($clinicId) {
            // 自クリニックの予約に紐付くリマインドのみ取得する
            $q->where('clinic_id', $clinicId);
        })->with('appointment');

        // 予約IDフィルタ
        if ($request->filled('appointment_id')) {
            $query->where('appointment_id', $request->appointment_id);
        }

        // ステータスフィルタ
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $logs = $query->orderByDesc('scheduled_at')->paginate(50);

        return response()->json($logs);
    }

    /**
     * 指定した予約のリマインドを手動で即時送信する
     * POST /api/reminders/send/{appointmentId}
     */
    public function sendNow(Request $request, int $appointmentId): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの予約であることを確認する
        $appointment = Appointment::where('clinic_id', $clinicId)
            ->with(['doctor', 'patient'])
            ->findOrFail($appointmentId);

        // ReminderServiceの手動送信メソッドを呼び出す
        $this->reminderService->sendNow($appointment);

        return response()->json(['message' => 'リマインドを送信しました。']);
    }
}
