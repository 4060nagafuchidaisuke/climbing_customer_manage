<?php

namespace App\Services;

use App\Enums\ClimbingExperience;
use App\Enums\MemberCategory;
use App\Enums\PlanType;
use App\Models\Member;
use Illuminate\Support\Facades\DB;

class MemberRegistrationService
{
    // ビジターさんの正会員化
    // 会員区分は任意（null なら未設定のまま。プランを登録する前に会員編集で設定する）
    public function register(Member $member, ?MemberCategory $category): void
    {
        // 本登録が完了していた場合
        if ($member->registered_at !== null) {
            throw new \DomainException('この会員はすでに本登録済みです');
        }

        // Categoryの確定
        $member->category = $category;

        // registered_at に now() をセット
        $member->registered_at = now();

        // この画面では登録料（¥1,000）の受領を確認しているので、支払い済みにする
        $member->registration_fee_paid = true;

        // DBに保存
        $member->save();
    }

    public function __construct(private MemberPlanService $planService) {}

    // 新規会員をフォームから作成（← リネーム：register → create）
    public function create(array $data): Member
    {
        return DB::transaction(function () use ($data) {
            if (empty($data['member_code'] ?? null)) {
                $data['member_code'] = Member::generateMemberCode();
            }
            $data['registered_at'] = now();

            // レベルが選ばれていなければ、クライミング経験から初期値を入れる（スタッフがあとで変えられる）
            if (empty($data['climbing_level']) && ! empty($data['climbing_experience'])) {
                $data['climbing_level'] = ClimbingExperience::from($data['climbing_experience'])->initialLevel();
            }

            // プランの料金（手で決めたとき）は会員情報ではないので分けておく
            $planPrice = isset($data['plan_price']) && $data['plan_price'] !== '' ? (int) $data['plan_price'] : null;
            unset($data['plan_price']);

            $member = Member::create($data);

            $member->waivers()->create([
                'version' => 'v1',
                'signed_at' => now(),
                'is_minor_signed' => ! empty($data['is_minor']),
                'guardian_name' => $data['guardian_name'] ?? null,
            ]);

            // プランは任意：店員登録は選ぶ／お客さん登録は無し
            if (! empty($data['plan_type'])) {
                $this->planService->change($member, PlanType::from($data['plan_type']), $planPrice);
            }

            return $member;
        });
    }
}
