<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Availability;
use App\Models\BlockedDate;
use App\Models\Doctor;
use Carbon\Carbon;

// 予約可能な空き枠を計算するサービスクラス
// 管理画面・患者向け予約ページの両方から使用する
class AvailabilityService
{
    /**
     * 指定した医師・日付の予約可能な空き枠一覧を返す
     *
     * @param  int     $doctorId  医師ID
     * @param  string  $date      日付文字列（例: "2025-06-12"）
     * @return array   空き枠の配列 [["time" => "09:00", "available" => true], ...]
     */
    public function getAvailableSlots(int $doctorId, string $date): array
    {
        // 医師情報を取得する（appointment_durationを使用する）
        $doctor = Doctor::findOrFail($doctorId);
        $duration = $doctor->appointment_duration; // スロット間隔（分）

        // 指定日付をAmerica/Torontoとして解釈する
        $targetDate = Carbon::parse($date, 'America/Toronto')->startOfDay();

        // =====================
        // ① 勤務日チェック
        // =====================

        // Carbonのdayofweekは 0=日曜〜6=土曜
        $dayOfWeek = $targetDate->dayOfWeek;

        $availability = Availability::where('doctor_id', $doctorId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->first();

        // この曜日に勤務スケジュールがなければ空配列を返す
        if (! $availability) {
            return [];
        }

        // =====================
        // ② 休診日チェック
        // =====================

        // クリニック全体（doctor_id=null）またはこの医師の休診レコードを取得する
        $blockedRecords = BlockedDate::where('blocked_date', $targetDate->toDateString())
            ->where(function ($query) use ($doctorId) {
                $query->whereNull('doctor_id')
                      ->orWhere('doctor_id', $doctorId);
            })
            ->get();

        // 終日休診レコードがあれば即座に空配列を返す
        foreach ($blockedRecords as $blocked) {
            if (is_null($blocked->start_time) && is_null($blocked->end_time)) {
                return [];
            }
        }

        // 部分休診の時間帯をCarbonオブジェクトのペアとして保持する
        $partialBlocks = $blockedRecords
            ->filter(fn ($b) => $b->start_time && $b->end_time)
            ->map(fn ($b) => [
                'start' => Carbon::parse($targetDate->toDateString().' '.$b->start_time, 'America/Toronto'),
                'end'   => Carbon::parse($targetDate->toDateString().' '.$b->end_time, 'America/Toronto'),
            ]);

        // =====================
        // ③ 既存予約の取得
        // =====================

        // DBはUTCで保存されているため、TorontoのStartOfDay/EndOfDayをUTCに変換してクエリする
        $dayStart = $targetDate->copy()->startOfDay()->utc();
        $dayEnd   = $targetDate->copy()->endOfDay()->utc();

        // cancelled と no_show はキャンセル済みのため除外する
        $bookedSlots = Appointment::where('doctor_id', $doctorId)
            ->whereBetween('appointment_at', [$dayStart, $dayEnd])
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get()
            ->map(fn ($appt) => [
                // appointment_atをAmerica/Torontoに変換して比較する
                'start' => Carbon::parse($appt->appointment_at)->timezone('America/Toronto'),
                'end'   => Carbon::parse($appt->appointment_at)->timezone('America/Toronto')
                               ->addMinutes($appt->duration_minutes),
            ]);

        // =====================
        // ④ スロット生成と空き判定
        // =====================

        $slots   = [];
        $now     = Carbon::now('America/Toronto');
        $isToday = $targetDate->isSameDay($now);

        // 診療開始時刻をCarbonに変換する
        $slotTime = Carbon::parse(
            $targetDate->toDateString().' '.$availability->start_time,
            'America/Toronto'
        );

        // 診療終了時刻をCarbonに変換する
        $endTime = Carbon::parse(
            $targetDate->toDateString().' '.$availability->end_time,
            'America/Toronto'
        );

        // スロット終了時刻が診療終了時刻を超えない間ループする
        while ($slotTime->copy()->addMinutes($duration)->lte($endTime)) {

            $slotEnd = $slotTime->copy()->addMinutes($duration);

            // 今日の場合、現在時刻以前のスロットは出力から除外する
            if ($isToday && $slotTime->lte($now)) {
                $slotTime->addMinutes($duration);
                continue;
            }

            $available = true;

            // 【チェックA】部分休診との重複判定
            // 重複条件: slot_start < blocked_end AND slot_end > blocked_start
            foreach ($partialBlocks as $block) {
                if ($slotTime->lt($block['end']) && $slotEnd->gt($block['start'])) {
                    $available = false;
                    break;
                }
            }

            // 【チェックB】既存予約との重複判定
            // 重複条件: slot_start < booking_end AND slot_end > booking_start
            if ($available) {
                foreach ($bookedSlots as $booked) {
                    if ($slotTime->lt($booked['end']) && $slotEnd->gt($booked['start'])) {
                        $available = false;
                        break;
                    }
                }
            }

            $slots[] = [
                'time'      => $slotTime->format('H:i'),
                'available' => $available,
            ];

            // 次のスロットへ進む
            $slotTime->addMinutes($duration);
        }

        return $slots;
    }
}
