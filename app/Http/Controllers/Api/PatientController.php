<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// 患者管理コントローラー（管理画面用）
// PIPEDA（カナダ個人情報保護法）に基づきdestroyは論理削除のみ実施する
// clinic_idは必ず $request->user()->clinic_id から取得し、URLパラメータは使用しない
class PatientController extends Controller
{
    /**
     * 患者一覧を取得する（ページネーション付き）
     * GET /api/patients?search=
     * クエリパラメータ:
     *   ?search= first_name / last_name / email を部分一致検索
     */
    public function index(Request $request): JsonResponse
    {
        // clinic_idはログインユーザーから取得する（URLパラメータ不可）
        $clinicId = $request->user()->clinic_id;

        $query = Patient::where('clinic_id', $clinicId);

        // 氏名・メールアドレスの部分一致検索
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // 20件ずつページネーションして返す
        $patients = $query->orderBy('last_name')->orderBy('first_name')->paginate(20);

        return response()->json($patients);
    }

    /**
     * 患者を新規登録する
     * POST /api/patients
     * 同一クリニック内のメールアドレス重複チェックを行い、重複時は422エラーを返す
     * consent_given_atは登録時点の日時を自動セットする
     */
    public function store(Request $request): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // バリデーション
        $validated = $request->validate([
            'first_name'    => ['required', 'string', 'max:255'],
            'last_name'     => ['required', 'string', 'max:255'],
            'email'         => ['required', 'string', 'email', 'max:255'],
            'phone'         => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'locale'        => ['nullable', 'in:en,fr'],
            'sms_consent'   => ['required', 'boolean'],
            'email_consent' => ['required', 'boolean'],
        ]);

        // 同一クリニック内のメールアドレス重複チェック
        $alreadyExists = Patient::where('clinic_id', $clinicId)
            ->where('email', $validated['email'])
            ->exists();

        if ($alreadyExists) {
            return response()->json([
                'message' => 'このメールアドレスはすでに登録されています。',
                'errors'  => ['email' => ['このメールアドレスはすでに登録されています。']],
            ], 422);
        }

        // 患者を作成する（同意取得日時は登録時点の日時を自動セット）
        $patient = Patient::create([
            ...$validated,
            'clinic_id'        => $clinicId,
            'consent_given_at' => now(),
        ]);

        return response()->json($patient, 201);
    }

    /**
     * 患者詳細を取得する
     * GET /api/patients/{id}
     * 直近5件の予約履歴を含めて返す
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの患者のみ取得できる
        // 直近5件の予約履歴を医師情報付きで取得する
        $patient = Patient::where('clinic_id', $clinicId)
            ->with(['appointments' => function ($query) {
                $query->with('doctor')
                      ->orderByDesc('appointment_at')
                      ->limit(5);
            }])
            ->findOrFail($id);

        return response()->json($patient);
    }

    /**
     * 患者情報を更新する
     * PATCH /api/patients/{id}
     * メールアドレスや同意フラグは変更不可（変更が必要な場合は別途手続きが必要）
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        $patient = Patient::where('clinic_id', $clinicId)->findOrFail($id);

        // バリデーション（すべて任意項目）
        $validated = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:255'],
            'last_name'  => ['sometimes', 'string', 'max:255'],
            'phone'      => ['sometimes', 'nullable', 'string', 'max:20'],
            'notes'      => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $patient->update($validated);

        return response()->json($patient->fresh());
    }

    /**
     * 患者を削除する（論理削除）
     * DELETE /api/patients/{id}
     * PIPEDA（カナダ個人情報保護法）に基づき物理削除は禁止
     * deleted_atに削除日時をセットするsoftDeleteを使用する
     */
    public function destroy(Request $request, int $id): Response
    {
        $clinicId = $request->user()->clinic_id;

        $patient = Patient::where('clinic_id', $clinicId)->findOrFail($id);

        // softDeleteを実行する（DBからは削除されずdeleted_atに日時が記録される）
        $patient->delete();

        // 204 No Content で返す
        return response()->noContent();
    }

    /**
     * 患者の予約履歴一覧を取得する
     * GET /api/patients/{id}/appointments
     * appointment_at 降順で全件返す
     */
    public function appointments(Request $request, int $id): JsonResponse
    {
        $clinicId = $request->user()->clinic_id;

        // 自クリニックの患者のみアクセス可能
        $patient = Patient::where('clinic_id', $clinicId)->findOrFail($id);

        // 予約履歴を医師情報付きで降順取得する
        $appointments = $patient->appointments()
            ->with('doctor')
            ->orderByDesc('appointment_at')
            ->get();

        return response()->json($appointments);
    }
}
