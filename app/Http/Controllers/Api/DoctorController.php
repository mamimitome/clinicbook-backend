<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

// 医師管理コントローラー（管理画面用）
// store() / update() はルート定義で role:admin ミドルウェア設定済み
// clinic_idは必ず $request->user()->clinic_id から取得し、URLパラメータは使用しない
class DoctorController extends Controller
{
    /**
     * 有効な医師一覧を取得する
     * GET /api/doctors
     * is_active=trueの医師のみ返す
     */
    public function index(Request $request): JsonResponse
    {
        // clinic_idはログインユーザーから取得する（URLパラメータ不可）
        $clinicId = $request->user()->clinic_id;

        // is_activeがtrueの医師のみ返す
        $doctors = Doctor::where('clinic_id', $clinicId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json($doctors);
    }

    /**
     * 医師を新規登録する
     * POST /api/doctors
     * このメソッドはルート定義で role:admin ミドルウェアが設定されているため
     * adminロール以外はアクセス不可（ここでの権限チェックは不要）
     */
    public function store(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // バリデーション
        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:255'],
            'specialty'            => ['required', 'string', 'max:255'],
            'bio'                  => ['nullable', 'string', 'max:5000'],
            'appointment_duration' => ['required', 'integer', 'min:5', 'max:480'],
        ]);

        // 医師を作成する
        $doctor = Doctor::create([
            ...$validated,
            'clinic_id' => $clinicId,
        ]);

        return response()->json($doctor, 201);
    }

    /**
     * 医師詳細を取得する
     * GET /api/doctors/{id}
     * 週次スケジュール（availability）を含めて返す
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの医師のみ取得できる
        // 週次スケジュールを曜日順で取得する
        $doctor = Doctor::where('clinic_id', $clinicId)
            ->with(['availabilities' => function ($query) {
                $query->where('is_active', true)->orderBy('day_of_week');
            }])
            ->findOrFail($id);

        return response()->json($doctor);
    }

    /**
     * 医師情報を更新する
     * PATCH /api/doctors/{id}
     * このメソッドはルート定義で role:admin ミドルウェアが設定されているため
     * adminロール以外はアクセス不可（ここでの権限チェックは不要）
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $doctor = Doctor::where('clinic_id', $clinicId)->findOrFail($id);

        // バリデーション（すべて任意項目）
        $validated = $request->validate([
            'name'                  => ['sometimes', 'string', 'max:255'],
            'specialty'             => ['sometimes', 'string', 'max:255'],
            'bio'                   => ['sometimes', 'nullable', 'string', 'max:5000'],
            'appointment_duration'  => ['sometimes', 'integer', 'min:5', 'max:480'],
            'is_accepting_patients' => ['sometimes', 'boolean'],
        ]);

        $doctor->update($validated);

        return response()->json($doctor->fresh());
    }
}
