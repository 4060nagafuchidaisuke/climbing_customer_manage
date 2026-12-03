<?php

namespace App\Services;

use App\Enums\PlanType;
use App\Models\Member;
use App\Models\MemberPlan;
use App\Models\Plan;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MemberPlanService
{
    // 「継続」を続けて押したとみなす秒数（この間の2回目は受け付けない）
    public const DOUBLE_SUBMIT_SECONDS = 10;

    /**
     * 期間パス（月パス・15日パス・半年パス）を同じパスで継続する（料金を受け取った前提）
     * まだ期間内なら今の終了日の翌日から、期限切れなら今日から、次の期間を作る
     * 今のパスは解約しない（終了日まで使える）。別のパスに変えるときは change() を使う
     * 料金は $price を渡せばその金額（スタッフが手で直したとき）、null なら料金表どおり（月パスは継続割）
     */
    public function renew(Member $member, ?int $price = null): MemberPlan
    {
        return DB::transaction(function () use ($member, $price) {
            // 同じ会員の継続・プラン変更が同時に走らないよう、会員の行をロックしてから今のプランを読む
            $this->lockMember($member);

            // ボタンの二度押し：直前に支払いを受けたばかりなら、もう一度継続しない（売上が二重になるのを防ぐ）
            $justCreated = MemberPlan::query()
                ->where('member_id', $member->id)
                ->where('paid_at', '>=', now()->subSeconds(self::DOUBLE_SUBMIT_SECONDS))
                ->exists();
            if ($justCreated) {
                throw new DomainException('たった今プランを登録したばかりです。二度押ししていないか、会員詳細で確認してください。');
            }

            $renewal = $this->renewalPreview($member);

            if ($renewal === null) {
                throw new DomainException('継続できるのは、月パス・15日パス・半年パスを使っていて、会員区分が設定されている会員だけです。');
            }

            return MemberPlan::create([
                'member_id' => $member->id,
                'plan_id' => $renewal['plan']->id,
                'price_paid' => $price ?? $renewal['price'],
                'paid_at' => now(), // 売上は継続した（支払った）日に入る
                'start_date' => $renewal['start_date'],
                'end_date' => $renewal['end_date'],
            ]);
        });
    }

    // 会員の行をロックする（トランザクションの中で呼ぶ）。同じ会員への処理を1つずつ順番にする
    private function lockMember(Member $member): void
    {
        Member::query()->whereKey($member->id)->lockForUpdate()->first();
    }

    /**
     * 継続したらどうなるか（プラン・期間・料金）。継続できないときは null
     * 編集画面で「継続」ボタンの横に期間と料金を出すのにも使う
     * month_number は月パスで「続けて何か月目か」（月パス以外は null）
     *
     * @return array{plan: Plan, start_date: Carbon, end_date: Carbon, month_number: ?int, price: int}|null
     */
    public function renewalPreview(Member $member): ?array
    {
        $current = $member->latestPlan()->with('plan')->first();
        $planType = $current?->plan->plan_type;

        if ($planType === null || ! $planType->isPeriodPass() || $member->category === null) {
            return null;
        }

        // まだ期間内なら今の終了日の翌日から、期限切れなら今日から
        $startDate = $current->end_date->gte(today())
            ? $current->end_date->copy()->addDay()
            : today();

        // 料金は今の会員区分で決める（区分が変わっていれば新しい料金になる）
        $plan = $this->findPlan($member, $planType);
        $monthNumber = $this->monthNumberFor($member, $planType, $startDate);

        return [
            'plan' => $plan,
            'start_date' => $startDate,
            'end_date' => $startDate->copy()->addDays($planType->durationDays()),
            'month_number' => $monthNumber,
            'price' => $plan->priceForMonth($monthNumber ?? 1),
        ];
    }

    /**
     * 今のプラン（最新の期間パス）の開始日・終了日をスタッフが直す
     * 直せるのは今のプランだけ。期間のないプラン（1日利用など）は何もしない
     * 売上は支払日で数えているので、日付を直しても売上の日は変わらない
     */
    public function updateCurrentDates(Member $member, string $startDate, string $endDate): void
    {
        $current = $member->latestPlan()->with('plan')->first();

        if ($current === null || ! $current->plan->plan_type->isPeriodPass()) {
            return;
        }

        $current->update([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    /**
     * 月パスを $startDate から始めると「続けて何か月目」になるか（月パス以外は null）
     * それより前の月パスを新しい順にたどり、すき間（期限切れから次の開始まで）が猶予日数以内なら続いているとみなす
     * 入力ミスで取り消したプランは数えない（乗り換えたプランは、使った分として数える）。アプリ導入前からの会員は履歴がないので1か月目になる（スタッフが料金を手で直す）
     */
    public function monthNumberFor(Member $member, PlanType $planType, Carbon $startDate): ?int
    {
        if ($planType !== PlanType::MONTHLY) {
            return null;
        }

        $graceDays = config('members.monthly_renewal_grace_days');

        $previousPasses = MemberPlan::query()
            ->where('member_id', $member->id)
            ->whereNull('voided_at')
            ->whereHas('plan', fn ($q) => $q->where('plan_type', PlanType::MONTHLY))
            ->whereDate('start_date', '<', $startDate)
            ->orderByDesc('start_date')
            ->get();

        $monthNumber = 1;
        $nextStart = $startDate->copy()->startOfDay();

        foreach ($previousPasses as $pass) {
            // 終了日の翌日から次の開始日の前日までが「使っていない日」。猶予日数を超えたら途切れている
            $unusedDays = $pass->end_date->copy()->addDay()->diffInDays($nextStart, false);
            if ($unusedDays > $graceDays) {
                break;
            }

            $monthNumber++;
            $nextStart = $pass->start_date->copy()->startOfDay();
        }

        return $monthNumber;
    }

    // 会員区分（料金の区分）と利用タイプから、料金表のプランを探す
    private function findPlan(Member $member, PlanType $planType): Plan
    {
        $priceTier = $member->category?->priceTier();

        if ($priceTier === null) {
            throw new DomainException('会員区分が未設定のため、プランを変更できません。');
        }

        return Plan::where('price_tier', $priceTier)
            ->where('plan_type', $planType)
            ->firstOrFail();
    }

    /**
     * 会員のプランを乗り換える（今のactiveを解約し、新プランを作成）
     * 料金は $price を渡せばその金額（スタッフが手で直したとき）、null なら料金表どおり
     * （月パスは、前の月パスから猶予日数以内なら継続割の料金）
     * 前のプランは使えなくなるが、お金は受け取っているので売上に残る
     * $voidCurrent が true なら、直前に入れたプラン（使えるもののうち最新の1件）を入力ミスとして取り消す（売上から外す）
     * 先払いした継続分など、それより前のプランは乗り換え扱いで売上に残る
     */
    public function change(Member $member, PlanType $planType, ?int $price = null, bool $voidCurrent = false): MemberPlan
    {
        // 1〜2. 会員区分(category) → 料金階層(price_tier) → plansマスタから該当プランを特定
        $plan = $this->findPlan($member, $planType);

        // 3. 期限の計算（単発はnull、期間パスは開始日＋日数）
        $days = $planType->durationDays();
        $startDate = now();
        $endDate = $days ? now()->addDays($days) : null;

        // 料金（解約する前に、これまでの月パスから何か月目かを数える）
        $price ??= $plan->priceForMonth($this->monthNumberFor($member, $planType, $startDate) ?? 1);

        // 4. 「解約して乗り換え」を1つの取引として実行
        return DB::transaction(function () use ($member, $plan, $price, $startDate, $endDate, $voidCurrent) {
            $this->lockMember($member);

            $activePlans = MemberPlan::query()
                ->where('member_id', $member->id)
                ->active();

            // 入力ミスなら、最新の1件にだけ取り消しの印を付けて売上から外す
            if ($voidCurrent) {
                (clone $activePlans)->latest('id')->first()?->update(['voided_at' => now()]);
            }

            // 今のactiveなプランをすべて使えなくする（乗り換え。売上には残る）
            $activePlans->update(['cancelled_at' => now()]);

            // 新しいプランを作成して返す
            return MemberPlan::create([
                'member_id' => $member->id,
                'plan_id' => $plan->id,
                'price_paid' => $price,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ]);
        });
    }
}
