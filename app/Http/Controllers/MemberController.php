<?php

namespace App\Http\Controllers;

use App\Enums\PlanType;
use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Disclaimer;
use App\Models\Member;
use App\Services\MemberPlanService;
use App\Services\MemberRegistrationService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Member::query()->with(['activePlan.plan', 'latestVisit'])->orderBy('created_at', 'desc');

        // 検索（氏名・会員番号）
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('member_code', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name_kana', 'like', "%{$search}%")
                    ->orWhere('first_name_kana', 'like', "%{$search}%");
            });
        }

        $members = $query->paginate(20)->withQueryString();

        return view('members.index', compact('members'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // 新規フォームデータを表示
        $data = session('member_form', []);
        $disclaimer = Disclaimer::latest()->first();

        return view('members.create', compact('data', 'disclaimer'));
    }

    /**
     * 店員用確認画面
     */
    public function confirm(StoreMemberRequest $request)
    {
        //
        $validated = $request->validated();
        session()->put('member_form', $validated);

        return view('members.confirm', ['data' => $validated]);

    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, MemberRegistrationService $registration)
    {
        $data = session('member_form');
        if (! $data) {
            return redirect()->route('members.create');
        }

        try {
            $member = $registration->create($data);
        } catch (DomainException $e) {
            return redirect()->route('members.create')->with('error', $e->getMessage());
        }

        session()->forget('member_form');

        return redirect()->route('members.show', $member)
            ->with('success', '新規会員の'.$member->full_name.'さんが仲間になりました');
    }

    /**
     * Display the specified resource.
     */
    public function show(Member $member)
    {
        // 会員詳細ページの表示
        $member->load([
            // プランを「開始日が新しい順」にならべる + plan も一緒に読み込む
            'memberPlans' => fn ($q) => $q->with('plan')->orderBy('start_date', 'desc'),

            'visits' => fn ($q) => $q->orderBy('check_in_at', 'desc')->limit(10),
            'staffNotes' => fn ($q) => $q->orderBy('created_at', 'desc'),
            'waivers',
        ]);

        return view('members.show', compact('member'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Member $member, MemberPlanService $service)
    {
        // 今の期間パス（開始日・終了日を直せる）と、継続したときの期間・料金
        $currentPass = $member->latestPlan()->with('plan')->first();
        if (! $currentPass?->plan->plan_type->isPeriodPass()) {
            $currentPass = null;
        }
        $renewal = $service->renewalPreview($member);

        // 編集フォーム
        return view('members.edit', compact('member', 'currentPass', 'renewal'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMemberRequest $request, Member $member, MemberPlanService $service)
    {
        // UpdateMemberRequestのrules()メソッド内の項目だけ$validatedに入れる
        $validated = $request->validated();

        // プランに関わる項目は会員情報とは別に扱うので分離する
        unset($validated['plan_type'], $validated['plan_price'], $validated['void_current_plan'], $validated['plan_start_date'], $validated['plan_end_date']);

        $planType = $request->enum('plan_type', PlanType::class);

        // 会員情報の更新とプランの変更は1つの取引にする（プランの変更が失敗したら、会員情報の変更も元に戻す）
        try {
            DB::transaction(function () use ($request, $member, $service, $validated, $planType) {
                // 会員情報の編集
                $member->update($validated);

                // プラン変更：現在のプランと異なる場合のみ実行
                $currentPlanType = $member->activePlan?->plan->plan_type;
                $changesPlan = $planType !== null && $planType !== $currentPlanType;

                // 今の期間パスの開始日・終了日の修正（別のプランに変えるときは新しいプランになるので直さない）
                if (! $changesPlan && $request->filled(['plan_start_date', 'plan_end_date'])) {
                    $service->updateCurrentDates($member, $request->input('plan_start_date'), $request->input('plan_end_date'));
                }

                if ($changesPlan) {
                    // 料金欄が空なら料金表どおり（月パスは継続割も自動）
                    $price = $request->filled('plan_price') ? $request->integer('plan_price') : null;
                    // 「今のプランは入力ミス」にチェックがあれば、前のプランを売上から外す
                    $service->change($member, $planType, $price, $request->boolean('void_current_plan'));
                }
            });
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }

        return redirect()->route('members.show', $member)->with('success', '会員情報を更新しました');
    }
}
