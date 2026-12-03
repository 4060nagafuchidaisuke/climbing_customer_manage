<?php

namespace App\Http\Controllers;

use App\Enums\PlanType;
use App\Http\Requests\ChangePlanRequest;
use App\Http\Requests\RenewPlanRequest;
use App\Models\Member;
use App\Services\MemberPlanService;
use DomainException;

class MemberPlanController extends Controller
{
    public function store(ChangePlanRequest $request, Member $member, MemberPlanService $service)
    {
        $planType = $request->enum('plan_type', PlanType::class);

        try {
            $service->change($member, $planType);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'プランを変更しました。');
    }

    // 期間パスの継続（編集画面の「継続」ボタン）。料金欄を空にしたら料金表どおり
    public function renew(RenewPlanRequest $request, Member $member, MemberPlanService $service)
    {
        $price = $request->filled('price') ? $request->integer('price') : null;

        try {
            $memberPlan = $service->renew($member, $price);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('members.edit', $member)->with(
            'success',
            $memberPlan->plan->plan_type->label().'を継続しました（'
                .$memberPlan->start_date->format('Y/m/d').' 〜 '.$memberPlan->end_date->format('Y/m/d')
                .'・¥'.number_format($memberPlan->price_paid).'）。'
        );
    }
}
