<?php

namespace App\Services;

use App\Enums\VisitSource;
use App\Enums\VisitType;
use App\Events\CheckedIn;
use App\Events\CheckedOut;
use App\Models\Member;
use App\Models\Visit;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class CheckinService
{
    /**
     * バーコードから入退店処理を行い、結果データを返す
     *
     * @return array<string, string>
     *
     * @throws RuntimeException 会員が見つからない場合
     */
    public function process(string $barcode): array
    {
        $memberCode = Member::normalizeMemberCode($barcode);

        $member = Member::where('member_code', $memberCode)->first(); // 正規化された会員番号を検索

        if (! $member) {
            throw new RuntimeException("会員が見つかりません：{$barcode}");
        }

        return $member->activeVisit
            ? $this->checkout($member, $member->activeVisit)
            : $this->checkin($member);
    }

    /** 入店処理 */
    private function checkin(Member $member): array
    {
        // 来店レコードの作成
        $visit = Visit::create([
            'member_id' => $member->id,
            'check_in_at' => now(),
            'visit_type' => VisitType::MEMBER,
            'visit_source' => VisitSource::BARCODE,
        ]);

        // Reverb に渡す（届かなくても入店の記録は済んでいるので、受付の処理は止めない）
        $this->broadcastSafely(fn () => CheckedIn::dispatch($visit));

        // 作製結果を返す
        return [
            'result_status' => 'checkin',
            'result_name' => $member->full_name,
            'result_time' => now()->format('H:i'),
            'result_plan' => $member->activePlan?->plan?->plan_type->label() ?? '都度利用',
        ];
    }

    /** 退店処理 */
    private function checkout(Member $member, Visit $activeVisit): array
    {
        $stayMinutes = $activeVisit->check_in_at->diffInMinutes(now());
        $activeVisit->update(['check_out_at' => now()]);

        $hours = intdiv($stayMinutes, 60);
        $mins = $stayMinutes % 60;
        $duration = $hours > 0 ? "{$hours}時間{$mins}分" : "{$mins}分";

        // Reverb に渡す（届かなくても退店の記録は済んでいるので、受付の処理は止めない）
        $this->broadcastSafely(fn () => CheckedOut::dispatch($activeVisit));

        return [
            'result_status' => 'checkout',
            'result_name' => $member->full_name,
            'result_time' => now()->format('H:i'),
            'result_duration' => $duration,
        ];
    }

    /**
     * ダッシュボードへのお知らせ（Reverb）を送る。Reverb が止まっていても例外にしない
     * 以前は送信の失敗がエラー扱いになり、入店は記録済みなのに「エラー」と表示され、
     * もう一度読み込むと退店になってしまっていた
     */
    private function broadcastSafely(callable $dispatch): void
    {
        try {
            $dispatch();
        } catch (Throwable $e) {
            Log::warning('Reverb への入退店のお知らせに失敗しました（Reverb が起動しているか確認）: '.$e->getMessage());
        }
    }
}
