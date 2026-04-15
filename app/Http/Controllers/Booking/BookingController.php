<?php

namespace App\Http\Controllers\Booking;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Services\AvailabilityService;
use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

// 患者向け予約ページコントローラー（認証不要）
// クリニック情報・医師一覧・空き枠取得・予約作成・キャンセル・日時変更を提供する
class BookingController extends Controller
{
    /**
     * AvailabilityServiceとReminderServiceをコンストラクタで依存注入する
     */
    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly ReminderService $reminderService,
    ) {}

    /**
     * booking_url_slug でクリニック情報を取得する
     * GET /api/booking/clinic/{slug}
     */
    public function getClinic(string $slug): JsonResponse
    {
        // is_active=trueのクリニックのみ返す
        $clinic = Clinic::where('booking_url_slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        return response()->json($clinic);
    }

    /**
     * クリニックに所属する医師一覧を取得する
     * GET /api/booking/clinic/{slug}/doctors
     * is_active=true かつ is_accepting_patients=true の医師のみ返す
     */
    public function getDoctors(string $slug): JsonResponse
    {
        $clinic = Clinic::where('booking_url_slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $doctors = Doctor::where('clinic_id', $clinic->id)
            ->where('is_active', true)
            ->where('is_accepting_patients', true)
            ->orderBy('name')
            ->get();

        return response()->json($doctors);
    }

    /**
     * 指定した医師・日付の予約可能な空き枠一覧を取得する
     * GET /api/booking/availability/{doctorId}/{date}
     * AvailabilityServiceに委譲して計算する
     */
    public function getAvailableSlots(int $doctorId, string $date): JsonResponse
    {
        $slots = $this->availabilityService->getAvailableSlots($doctorId, $date);

        return response()->json($slots);
    }

    /**
     * 患者本人が予約を作成する
     * POST /api/booking/appointments
     * Patient::firstOrCreate で患者を検索または新規作成する
     * 二重予約チェック・cancellation_token生成・リマインドスケジューリングを行う
     */
    public function store(Request $request): JsonResponse
    {
        // バリデーション
        $validated = $request->validate([
            'clinic_slug'    => ['required', 'string'],
            'doctor_id'      => ['required', 'integer'],
            'appointment_at' => ['required', 'date', 'after:now'],
            'first_name'     => ['required', 'string', 'max:255'],
            'last_name'      => ['required', 'string', 'max:255'],
            'email'          => ['required', 'string', 'email', 'max:255'],
            'phone'          => ['nullable', 'string', 'max:20'],
            'sms_consent'    => ['required', 'boolean'],
        ]);

        // booking_url_slug でクリニックを特定する
        $clinic = Clinic::where('booking_url_slug', $validated['clinic_slug'])
            ->where('is_active', true)
            ->firstOrFail();

        // 指定医師が自クリニックに所属しているか確認する
        $doctor = Doctor::where('clinic_id', $clinic->id)
            ->where('id', $validated['doctor_id'])
            ->where('is_active', true)
            ->where('is_accepting_patients', true)
            ->firstOrFail();

        // 二重予約チェック（同一医師・同一日時）
        $alreadyBooked = Appointment::where('doctor_id', $doctor->id)
            ->where('appointment_at', $validated['appointment_at'])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->exists();

        if ($alreadyBooked) {
            return response()->json([
                'message' => 'この日時はすでに予約が入っています。別の日時を選択してください。',
            ], 422);
        }

        // 患者を検索または新規作成する（clinic_id + email で一意）
        // 既存患者が見つかった場合は新規登録項目を上書きしない
        $patient = Patient::firstOrCreate(
            [
                'clinic_id' => $clinic->id,
                'email'     => $validated['email'],
            ],
            [
                'first_name'       => $validated['first_name'],
                'last_name'        => $validated['last_name'],
                'phone'            => $validated['phone'] ?? null,
                'sms_consent'      => $validated['sms_consent'],
                'email_consent'    => false, // メール同意はデフォルトfalse
                'consent_given_at' => now(),
            ]
        );

        // 予約を作成する
        $appointment = Appointment::create([
            'clinic_id'          => $clinic->id,
            'doctor_id'          => $doctor->id,
            'patient_id'         => $patient->id,
            'booked_by'          => null, // 患者本人による予約のためnull
            'appointment_at'     => $validated['appointment_at'],
            'duration_minutes'   => $doctor->appointment_duration,
            'status'             => 'scheduled',
            'visit_type'         => 'new_patient', // 患者向け予約はデフォルトで新患
            // cancellation_tokenはStr::random(32)で生成する（CLAUDE.mdルール6）
            'cancellation_token' => Str::random(32),
        ]);

        // リマインド（予約確認・前日・2時間前等）をスケジュールする
        $this->reminderService->scheduleReminders($appointment);

        return response()->json([
            'appointment' => $appointment->load(['doctor', 'patient']),
            'token'       => $appointment->cancellation_token, // キャンセル・変更用トークン
        ], 201);
    }

    /**
     * cancellation_token で予約内容を確認する
     * GET /api/booking/appointments/{token}
     */
    public function show(string $token): JsonResponse
    {
        $appointment = Appointment::with(['doctor', 'patient', 'clinic'])
            ->where('cancellation_token', $token)
            ->firstOrFail();

        return response()->json($appointment);
    }

    /**
     * 患者本人が予約をキャンセルする
     * PATCH /api/booking/appointments/{token}/cancel
     * 予約の24時間前を過ぎている場合は422エラーを返す
     */
    public function cancel(string $token): JsonResponse
    {
        $appointment = Appointment::where('cancellation_token', $token)->firstOrFail();

        // すでにキャンセル済みの場合はエラー
        if ($appointment->status === 'cancelled') {
            return response()->json([
                'message' => 'この予約はすでにキャンセルされています。',
            ], 422);
        }

        // キャンセル期限チェック（予約日時の24時間前まで可能）
        $cancelDeadline = Carbon::parse($appointment->appointment_at)
            ->timezone('America/Toronto')
            ->subHours(24);

        if (Carbon::now('America/Toronto')->gte($cancelDeadline)) {
            return response()->json([
                'message' => '予約日時の24時間前を過ぎているためキャンセルできません。クリニックへ直接お問い合わせください。',
            ], 422);
        }

        // キャンセル情報を記録する
        $appointment->update([
            'status'       => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => 'patient', // 患者本人によるキャンセル
        ]);

        // pending状態のリマインドを送信不要（skipped）に変更する
        $appointment->reminders()
            ->where('status', 'pending')
            ->update(['status' => 'skipped']);

        return response()->json(['message' => '予約をキャンセルしました。']);
    }

    /**
     * 患者本人が予約日時を変更する
     * PATCH /api/booking/appointments/{token}/reschedule
     * 新しい日時に変更し、リマインドを再スケジュールする
     */
    public function reschedule(Request $request, string $token): JsonResponse
    {
        $appointment = Appointment::where('cancellation_token', $token)->firstOrFail();

        // キャンセル済み・完了済みの予約は変更不可
        if (in_array($appointment->status, ['cancelled', 'completed', 'no_show'])) {
            return response()->json([
                'message' => 'この予約は変更できません。',
            ], 422);
        }

        // バリデーション
        $validated = $request->validate([
            'appointment_at' => ['required', 'date', 'after:now'],
        ]);

        // 二重予約チェック（自分自身は除外する）
        $alreadyBooked = Appointment::where('doctor_id', $appointment->doctor_id)
            ->where('appointment_at', $validated['appointment_at'])
            ->where('id', '!=', $appointment->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->exists();

        if ($alreadyBooked) {
            return response()->json([
                'message' => 'この日時はすでに予約が入っています。別の日時を選択してください。',
            ], 422);
        }

        // 日時変更時はpendingリマインドを全削除して再スケジュールする
        $appointment->reminders()->where('status', 'pending')->delete();

        $appointment->update(['appointment_at' => $validated['appointment_at']]);

        // 新しい日時でリマインドを再スケジュールする
        $this->reminderService->scheduleReminders($appointment->fresh());

        return response()->json([
            'appointment' => $appointment->fresh()->load(['doctor', 'patient']),
            'token'       => $appointment->cancellation_token,
        ]);
    }
}
