<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// 予約管理コントローラー（管理画面用）
// clinic_idは必ず $request->user()->clinic_id から取得し、URLパラメータは使用しない
class AppointmentController extends Controller
{
    /**
     * ReminderServiceをコンストラクタで依存注入する
     */
    public function __construct(
        private readonly ReminderService $reminderService,
    ) {}

    /**
     * 予約一覧を取得する
     * GET /api/appointments
     * クエリパラメータ:
     *   ?date=      YYYY-MM-DD で日付フィルタ
     *   ?doctor_id= 医師IDでフィルタ
     *   ?status=    ステータスでフィルタ
     */
    public function index(Request $request): JsonResponse
    {
        // clinic_idはログインユーザーから取得する（URLパラメータ不可）
        $clinicId = $request->user()->clinic_id;

        $query = Appointment::with(['doctor', 'patient'])
            ->where('clinic_id', $clinicId);

        // 日付フィルタ（指定日の00:00:00〜23:59:59）
        if ($request->filled('date')) {
            $date = Carbon::parse($request->date)->timezone('America/Toronto');
            $query->whereBetween('appointment_at', [
                $date->copy()->startOfDay(),
                $date->copy()->endOfDay(),
            ]);
        }

        // 医師IDフィルタ
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        // ステータスフィルタ
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $appointments = $query->orderBy('appointment_at')->get();

        return response()->json($appointments);
    }

    /**
     * 週表示用の予約一覧を取得する
     * GET /api/appointments/week
     * クエリパラメータ:
     *   ?start=     週の開始日（月曜日）YYYY-MM-DD
     *   ?doctor_id= 医師IDでフィルタ（任意）
     *
     * レスポンス例:
     *   {"2025-06-10": [...], "2025-06-11": [...], ...}
     */
    public function week(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 開始日が未指定の場合は今週の月曜日を使用する
        $startOfWeek = $request->filled('start')
            ? Carbon::parse($request->start)->timezone('America/Toronto')->startOfDay()
            : Carbon::now('America/Toronto')->startOfWeek(Carbon::MONDAY)->startOfDay();

        // 月曜〜日曜の7日間
        $endOfWeek = $startOfWeek->copy()->addDays(6)->endOfDay();

        $query = Appointment::with(['doctor', 'patient'])
            ->where('clinic_id', $clinicId)
            ->whereBetween('appointment_at', [$startOfWeek, $endOfWeek]);

        // 医師IDフィルタ（任意）
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->doctor_id);
        }

        $appointments = $query->orderBy('appointment_at')->get();

        // 日付（YYYY-MM-DD）をキーにしてグループ化する
        $grouped = $appointments->groupBy(function (Appointment $appointment) {
            return Carbon::parse($appointment->appointment_at)
                ->timezone('America/Toronto')
                ->toDateString();
        });

        return response()->json($grouped);
    }

    /**
     * 予約を新規作成する
     * POST /api/appointments
     * 二重予約チェック・cancellation_token生成・リマインドスケジューリングを行う
     */
    public function store(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // バリデーション
        $validated = $request->validate([
            'doctor_id'        => ['required', 'integer', 'exists:doctors,id'],
            'patient_id'       => ['required', 'integer', 'exists:patients,id'],
            'appointment_at'   => ['required', 'date', 'after:now'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'visit_type'       => ['required', 'in:new_patient,follow_up,annual_physical,urgent,other'],
            'reason'           => ['nullable', 'string', 'max:1000'],
        ]);

        // 二重予約チェック（同一医師・同一日時が存在する場合は422エラー）
        $alreadyBooked = Appointment::where('doctor_id', $validated['doctor_id'])
            ->where('appointment_at', $validated['appointment_at'])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->exists();

        if ($alreadyBooked) {
            return response()->json([
                'message' => 'この日時はすでに予約が入っています。',
            ], 422);
        }

        // 予約を作成する
        $appointment = Appointment::create([
            ...$validated,
            'clinic_id'          => $clinicId,
            'booked_by'          => $request->user()->id,  // 予約作成スタッフのID
            'status'             => 'scheduled',
            // cancellation_tokenはStr::random(32)で生成する（CLAUDE.mdルール6）
            'cancellation_token' => Str::random(32),
        ]);

        // リマインド（予約確認・前日・当日等）をスケジュールする
        $this->reminderService->scheduleReminders($appointment);

        return response()->json($appointment->load(['doctor', 'patient']), 201);
    }

    /**
     * 予約詳細を取得する
     * GET /api/appointments/{id}
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの予約のみ取得できる
        $appointment = Appointment::with(['doctor', 'patient', 'reminders'])
            ->where('clinic_id', $clinicId)
            ->findOrFail($id);

        return response()->json($appointment);
    }

    /**
     * 予約情報を更新する
     * PATCH /api/appointments/{id}
     * appointment_at が変更された場合はpendingリマインドを削除して再スケジュールする
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $appointment = Appointment::where('clinic_id', $clinicId)->findOrFail($id);

        // バリデーション（すべて任意項目）
        $validated = $request->validate([
            'appointment_at'  => ['sometimes', 'date', 'after:now'],
            'doctor_id'       => ['sometimes', 'integer', 'exists:doctors,id'],
            'visit_type'      => ['sometimes', 'in:new_patient,follow_up,annual_physical,urgent,other'],
            'internal_notes'  => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        // appointment_atが変更される場合は二重予約チェックを行う
        if (isset($validated['appointment_at']) &&
            $validated['appointment_at'] !== $appointment->appointment_at->toDateTimeString()) {

            $doctorId = $validated['doctor_id'] ?? $appointment->doctor_id;

            $alreadyBooked = Appointment::where('doctor_id', $doctorId)
                ->where('appointment_at', $validated['appointment_at'])
                ->where('id', '!=', $appointment->id)
                ->whereNotIn('status', ['cancelled', 'no_show'])
                ->exists();

            if ($alreadyBooked) {
                return response()->json([
                    'message' => 'この日時はすでに予約が入っています。',
                ], 422);
            }

            // 日時変更時はpendingリマインドを全削除して再スケジュールする
            $appointment->reminders()->where('status', 'pending')->delete();

            $appointment->update($validated);

            $this->reminderService->scheduleReminders($appointment->fresh());
        } else {
            $appointment->update($validated);
        }

        return response()->json($appointment->fresh()->load(['doctor', 'patient']));
    }

    /**
     * 予約をキャンセルする
     * PATCH /api/appointments/{id}/cancel
     * cancelled_at・cancelled_byを記録し、pendingリマインドをskippedに変更する
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $appointment = Appointment::where('clinic_id', $clinicId)->findOrFail($id);

        // すでにキャンセル済みの場合はエラー
        if ($appointment->status === 'cancelled') {
            return response()->json([
                'message' => 'この予約はすでにキャンセルされています。',
            ], 422);
        }

        // キャンセル情報を記録する
        $appointment->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => 'clinic', // スタッフによるキャンセル
        ]);

        // pending状態のリマインドを送信不要（skipped）に変更する
        $appointment->reminders()
            ->where('status', 'pending')
            ->update(['status' => 'skipped']);

        return response()->json($appointment->fresh());
    }

    /**
     * 無断キャンセル（ノーショー）を記録する
     * PATCH /api/appointments/{id}/no-show
     * no_showフォローアップリマインドをスケジュールする
     */
    public function markNoShow(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $appointment = Appointment::where('clinic_id', $clinicId)->findOrFail($id);

        // ステータスをno_showに更新する
        $appointment->update(['status' => 'no_show']);

        // フォローアップ（no_show_followup）リマインドをスケジュールする
        $this->reminderService->scheduleNoShowFollowup($appointment);

        return response()->json($appointment->fresh());
    }

    /**
     * チェックインを記録する
     * PATCH /api/appointments/{id}/check-in
     * 患者が来院したことを記録し、ステータスをchecked_inに更新する
     */
    public function checkIn(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $appointment = Appointment::where('clinic_id', $clinicId)->findOrFail($id);

        // ステータスをchecked_inに更新する
        $appointment->update(['status' => 'checked_in']);

        return response()->json($appointment->fresh()->load(['doctor', 'patient']));
    }
}
