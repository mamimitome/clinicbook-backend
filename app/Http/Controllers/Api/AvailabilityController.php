<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Availability;
use App\Models\BlockedDate;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// 予約枠・スケジュール管理コントローラー（管理画面用）
// clinic_idは必ず $request->user()->clinic_id から取得し、URLパラメータは使用しない
class AvailabilityController extends Controller
{
    /**
     * 指定した医師の週次スケジュール一覧を取得する
     * GET /api/availability/doctor/{doctorId}
     * 曜日順（0=日〜6=土）で返す
     */
    public function index(Request $request, int $doctorId): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの医師であることを確認する
        Doctor::where('clinic_id', $clinicId)->findOrFail($doctorId);

        $availabilities = Availability::where('doctor_id', $doctorId)
            ->orderBy('day_of_week')
            ->get();

        return response()->json($availabilities);
    }

    /**
     * 指定した医師の週次スケジュールを一括保存する
     * PUT /api/availability/doctor/{doctorId}
     * 既存レコードを全削除してから新規保存する（完全置換）
     *
     * リクエスト例:
     * {
     *   "schedules": [
     *     { "day_of_week": 1, "start_time": "09:00", "end_time": "17:00", "is_active": true },
     *     { "day_of_week": 3, "start_time": "09:00", "end_time": "13:00", "is_active": true }
     *   ]
     * }
     */
    public function upsert(Request $request, int $doctorId): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの医師であることを確認する
        Doctor::where('clinic_id', $clinicId)->findOrFail($doctorId);

        // バリデーション
        $validated = $request->validate([
            'schedules'                  => ['required', 'array'],
            'schedules.*.day_of_week'   => ['required', 'integer', 'between:0,6'],
            'schedules.*.start_time'    => ['required', 'date_format:H:i'],
            'schedules.*.end_time'      => ['required', 'date_format:H:i'],
            'schedules.*.is_active'     => ['sometimes', 'boolean'],
        ]);

        // end_time > start_time チェック（Laravelのafter:ルールは配列内では使用不可）
        foreach ($validated['schedules'] as $index => $schedule) {
            if ($schedule['end_time'] <= $schedule['start_time']) {
                return response()->json([
                    'message' => 'バリデーションエラー',
                    'errors'  => [
                        "schedules.{$index}.end_time" => ['終了時刻は開始時刻より後の時間を指定してください。'],
                    ],
                ], 422);
            }
        }

        // 同一曜日の重複チェック
        $dayOfWeeks = array_column($validated['schedules'], 'day_of_week');
        if (count($dayOfWeeks) !== count(array_unique($dayOfWeeks))) {
            return response()->json([
                'message' => '同じ曜日のスケジュールが重複しています。',
            ], 422);
        }

        // 既存スケジュールを全削除してから新規保存する
        Availability::where('doctor_id', $doctorId)->delete();

        foreach ($validated['schedules'] as $schedule) {
            Availability::create([
                'doctor_id'   => $doctorId,
                'day_of_week' => $schedule['day_of_week'],
                'start_time'  => $schedule['start_time'],
                'end_time'    => $schedule['end_time'],
                'is_active'   => $schedule['is_active'] ?? true,
            ]);
        }

        // 保存後のスケジュールを曜日順で返す
        $result = Availability::where('doctor_id', $doctorId)
            ->orderBy('day_of_week')
            ->get();

        return response()->json($result);
    }

    /**
     * クリニックの休診日一覧を取得する
     * GET /api/availability/blocked
     * 医師情報も含めて返す（doctor_id=nullはクリニック全体の休診）
     */
    public function blockedDates(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $blocked = BlockedDate::where('clinic_id', $clinicId)
            ->with('doctor')
            ->orderBy('blocked_date')
            ->get();

        return response()->json($blocked);
    }

    /**
     * 休診日を追加する
     * POST /api/availability/blocked
     * doctor_id=nullの場合はクリニック全体の休診として登録する
     */
    public function addBlockedDate(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // バリデーション
        $validated = $request->validate([
            'blocked_date' => ['required', 'date'],
            'doctor_id'    => ['nullable', 'integer', 'exists:doctors,id'],
            'start_time'   => ['nullable', 'date_format:H:i', 'required_with:end_time'],
            'end_time'     => ['nullable', 'date_format:H:i', 'required_with:start_time'],
            'reason'       => ['nullable', 'string', 'max:500'],
        ]);

        // end_time > start_time チェック（両方指定されている場合のみ）
        if (! empty($validated['start_time']) && ! empty($validated['end_time'])) {
            if ($validated['end_time'] <= $validated['start_time']) {
                return response()->json([
                    'message' => '終了時刻は開始時刻より後の時間を指定してください。',
                ], 422);
            }
        }

        $blocked = BlockedDate::create([
            ...$validated,
            'clinic_id' => $clinicId,
        ]);

        return response()->json($blocked->load('doctor'), 201);
    }

    /**
     * 休診日を削除する
     * DELETE /api/availability/blocked/{id}
     */
    public function removeBlockedDate(Request $request, int $id): Response
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの休診日のみ削除できる
        $blocked = BlockedDate::where('clinic_id', $clinicId)->findOrFail($id);
        $blocked->delete();

        return response()->noContent();
    }
}
