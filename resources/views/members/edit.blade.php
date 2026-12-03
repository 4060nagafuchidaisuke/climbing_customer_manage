@push('scripts')
    @vite('resources/js/guest-complete.js')
@endpush

<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div class="flex items-center gap-3">
                <a href="{{ route('members.show', $member) }}"
                   class="text-gray-400 hover:text-gray-600 text-sm">← 詳細に戻る</a>
                <h2 class="absolute left-1/2 -translate-x-1/2 font-semibold text-xl text-gray-800">
                    会員情報の編集
                </h2>
                <span class="text-sm text-gray-500 font-mono">{{ $member->member_code }}</span>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

        @if (session('success'))
            <div class="mb-6 p-4 bg-emerald-50 border border-emerald-200 rounded-lg text-emerald-700 text-sm">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm">
                {{ session('error') }}
            </div>
        @endif

            {{-- バリデーションエラー表示 --}}
            @if($errors->any())
                <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg">
                    <p class="text-red-700 font-medium text-sm mb-2">入力内容を確認してください：</p>
                    <ul class="text-red-600 text-sm list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 会員証（QRコード再発行用） --}}
            <div class="mb-6 bg-white/80 rounded-lg shadow p-6 flex flex-col items-center">
                <h3 class="font-semibold text-gray-700 mb-3">会員証（QRコード）</h3>
                <canvas id="qr-code" data-code="{{ $member->member_code }}"></canvas>
                <p class="mt-3 text-2xl font-mono tracking-widest text-gray-800">{{ $member->member_code }}</p>
                <p class="mt-1 text-xs text-gray-400">
                    お客様がスクショを紛失した場合は、この画面を提示して再撮影してもらってください
                </p>
            </div>

            <form method="POST" action="{{ route('members.update', $member) }}">
                @csrf
                @method('PUT')

                <div class="space-y-6">

                    {{-- 基本情報 --}}
                    <div class="bg-white/80 rounded-lg shadow p-6">
                        <h3 class="font-semibold text-gray-700 mb-4 pb-2 border-b">★基本情報</h3>
                        <div class="grid grid-cols-2 gap-4">

                            {{-- 会員番号の編集--}}
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">会員番号<span class="text-red-500">*</span></label>
                                <input type="text" name="member_code"
                                        value="{{ old('member_code', $member->member_code) }}"
                                        class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                            focus:ring-slate-500 focus:border-slate-500">
                                @error('member_code')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- 名前の管理--}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    姓 <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="last_name"
                                       value="{{ old('last_name', $member->last_name) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500
                                              @error('last_name') border-red-400 @enderror">
                                @error('last_name')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    名 <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="first_name"
                                       value="{{ old('first_name', $member->first_name) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500
                                              @error('first_name') border-red-400 @enderror">
                                @error('first_name')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    姓（全角カナ）<span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="last_name_kana"
                                       value="{{ old('last_name_kana', $member->last_name_kana) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500
                                              @error('last_name_kana') border-red-400 @enderror">
                                @error('last_name_kana')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    名（全角カナ）<span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="first_name_kana"
                                       value="{{ old('first_name_kana', $member->first_name_kana) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500
                                              @error('first_name_kana') border-red-400 @enderror">
                                @error('first_name_kana')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- 生年月日--}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    生年月日
                                </label>
                                <input type="date" name="birth_date"
                                       value="{{ old('birth_date', $member->birth_date?->format('Y-m-d')) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500
                                              @error('birth_date') border-red-400 @enderror">
                                @error('birth_date')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- 会員区分は料金を決めるものなので、「プラン変更」の中（利用タイプの下）に置いている --}}

                            {{-- 性別の選択 --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">性別</label>
                                <select name="gender"
                                        class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                               focus:ring-slate-500 focus:border-slate-500">
                                    <option value="">選択してください</option>
                                    @foreach(\App\Enums\Gender::cases() as $case)
                                        <option value="{{ $case->value }}"
                                            @selected(old('gender', $member->gender?->value) === $case->value)>
                                            {{ $case->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- 電話番号の入力 --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">電話番号（半角数字） <span class="text-red-500">*</span></label>
                                <input type="text" name="phone"
                                       value="{{ old('phone', $member->phone) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500
                                              @error('phone') border-red-400 @enderror">
                                @error('phone')
                                    <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                @enderror
                            </div>

                            {{-- お店の Forms に合わせた必須項目（年齢区分・お住まい・クライミング経験） --}}
                            <x-member.radio-group class="col-span-2" name="is_minor" label="年齢区分"
                                :options="['1' => '18歳未満', '0' => '18歳以上']" :value="$member->is_minor" />
                            <x-member.radio-group class="col-span-2" name="residence_area" label="お住まい"
                                :options="\App\Enums\ResidenceArea::options()" :value="$member->residence_area" />
                            <x-member.radio-group class="col-span-2" name="climbing_experience" label="クライミング経験"
                                :options="\App\Enums\ClimbingExperience::options()" :value="$member->climbing_experience" />

                            {{--メール・SNS--}}
                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">●メールアドレス、SNSアカウント●</label>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">メールアドレス、もしくはお持ちのSNSアカウント名</label>
                                        <input type="text" name="email"
                                            value="{{ old('email', $member->email) }}"
                                            class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                                    focus:ring-slate-500 focus:border-slate-500
                                                    @error('email') border-red-400 @enderror">
                                        @error('email')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>

                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">左のアドレス欄に入力したSNSの種類</label>
                                        <select name="contact_type"
                                                class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                                    focus:ring-slate-500 focus:border-slate-500">
                                            <option value="">選択してください</option>
                                            @foreach(\App\Enums\ContactType::cases() as $case)
                                                <option value="{{ $case->value }}"
                                                    @selected(old('contact_type', $member->contact_type?->value) === $case->value)>
                                                    {{ $case->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('contact_type')
                                            <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            {{-- 郵便番号 --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">郵便番号（半角数字）</label>
                                <input type="text" name="postal_code"
                                       value="{{ old('postal_code', $member->postal_code) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500">
                            </div>

                            {{-- 登攀レベル --}}
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">クライミングレベル</label>
                                <select name="climbing_level"
                                        class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                               focus:ring-slate-500 focus:border-slate-500">
                                    <option value="">選択してください</option>
                                    @foreach(\App\Enums\ClimbingLevel::cases() as $case)
                                        <option value="{{ $case->value }}"
                                            @selected(old('climbing_level', $member->climbing_level?->value) === $case->value)>
                                            {{ $case->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">住所</label>
                                <input type="text" name="address"
                                       value="{{ old('address', $member->address) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500">
                            </div>

                            <div class="col-span-2">
                                <label class="block text-sm font-medium text-gray-700 mb-1">負傷・注意事項</label>
                                <textarea name="injury_notes" rows="2"
                                          class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                                 focus:ring-slate-500 focus:border-slate-500">{{ old('injury_notes', $member->injury_notes) }}</textarea>
                            </div>

                        </div>
                    </div>

                    {{-- 緊急連絡先 --}}
                    <div class="bg-white/80 rounded-lg shadow p-6">
                        <h3 class="font-semibold text-gray-700 mb-4 pb-2 border-b">緊急連絡先</h3>
                        <div class="grid grid-cols-3 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">氏名</label>
                                <input type="text" name="emergency_name"
                                       value="{{ old('emergency_name', $member->emergency_name) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">続柄</label>
                                <input type="text" name="emergency_relation"
                                       value="{{ old('emergency_relation', $member->emergency_relation) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">電話番号（半角数字）</label>
                                <input type="text" name="emergency_phone"
                                       value="{{ old('emergency_phone', $member->emergency_phone) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500">
                            </div>
                        </div>
                    </div>

                    {{-- 未成年・保護者情報 --}}
                    <div class="bg-white/80 rounded-lg shadow p-6">
                        {{-- 未成年かどうかは基本情報の「年齢区分」で選ぶ --}}
                        <h3 class="font-semibold text-gray-700 mb-4 pb-2 border-b">保護者情報（18歳未満の方のみ）</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">保護者氏名</label>
                                <input type="text" name="guardian_name"
                                       value="{{ old('guardian_name', $member->guardian_name) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">保護者電話番号（半角数字）</label>
                                <input type="text" name="guardian_phone"
                                       value="{{ old('guardian_phone', $member->guardian_phone) }}"
                                       class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                              focus:ring-slate-500 focus:border-slate-500">
                            </div>
                        </div>
                    </div>

                    {{-- スタッフメモ --}}
                    <div class="bg-white/80 rounded-lg shadow p-6">
                        <h3 class="font-semibold text-gray-700 mb-4 pb-2 border-b">スタッフ用メモ</h3>
                        <div class="mb-4">
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                                <input type="checkbox" name="caution_flag" value="1"
                                       {{ old('caution_flag', $member->caution_flag) ? 'checked' : '' }}
                                       class="rounded border-gray-300 text-red-500
                                              focus:ring-red-400">
                                <span class="text-red-600 font-medium">注意フラグを立てる</span>
                            </label>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">注意メモ</label>
                            <textarea name="caution_notes" rows="2"
                                      class="w-full rounded-md border-gray-300 shadow-sm text-sm
                                             focus:ring-slate-500 focus:border-slate-500">{{ old('caution_notes', $member->caution_notes) }}</textarea>
                        </div>
                    </div>

                    {{-- プラン変更 --}}
                    <div class="mt-6 bg-white/80 rounded-lg shadow p-6">
                        <h3 class="font-semibold text-gray-700 mb-4 pb-2 border-b">プラン変更</h3>

                        {{-- 現在のプラン --}}
                        <p class="text-sm text-gray-600 mb-4">
                            現在の利用タイプ：
                            <span class="font-medium">
                                {{ ($currentPass ?? $member->activePlan)?->plan->plan_type->label() ?? '（未設定）' }}
                            </span>
                            <x-plan.expiry-badge :member-plan="$currentPass" class="ml-1" />
                        </p>

                        {{-- 今の期間パス：開始日・終了日の修正と、同じパスでの継続 --}}
                        @if ($currentPass)
                            <div class="mb-6 p-4 rounded-md bg-gray-50 border border-gray-200 space-y-4">

                                {{-- 開始日・終了日（開始日を変えると終了日を自動で計算し直す。終了日はそのあと自由に直せる） --}}
                                @php
                                    $passStart = old('plan_start_date', $currentPass->start_date->format('Y-m-d'));
                                    $passEnd = old('plan_end_date', $currentPass->end_date->format('Y-m-d'));
                                @endphp
                                <div x-data="{
                                        start: @js($passStart),
                                        end: @js($passEnd),
                                        days: {{ $currentPass->plan->plan_type->durationDays() }},
                                        recalc() {
                                            if (! this.start) return;
                                            const d = new Date(this.start + 'T00:00:00');
                                            d.setDate(d.getDate() + this.days);
                                            const pad = (n) => String(n).padStart(2, '0');
                                            this.end = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                                        },
                                    }">
                                    <span class="block text-sm font-medium text-gray-700 mb-1">今のパスの期間</span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="date" name="plan_start_date" value="{{ $passStart }}" x-model="start" @change="recalc()"
                                               class="rounded-md border-gray-300 shadow-sm text-sm focus:ring-slate-500 focus:border-slate-500">
                                        <span class="text-gray-500">〜</span>
                                        <input type="date" name="plan_end_date" value="{{ $passEnd }}" x-model="end"
                                               class="rounded-md border-gray-300 shadow-sm text-sm focus:ring-slate-500 focus:border-slate-500">
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">
                                        開始日を変えると終了日を自動で計算し直します。終了日はそのあと自由に直せます。「更新する」で保存します。
                                    </p>
                                    @error('plan_start_date')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                    @error('plan_end_date')
                                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- 継続（同じパスのみ。下のプルダウンで別のプランを選んでいる間は押せない） --}}
                                @if ($renewal)
                                    {{-- 料金は料金表どおり（月パスは何か月目かで継続割）を最初から入れておき、スタッフが手で直せる --}}
                                    @php
                                        $renewLabel = $renewal['plan']->plan_type->label();
                                        $renewPrice = old('price', $renewal['price']);
                                    @endphp
                                    <div x-data="{
                                            changed: false,
                                            sending: false,
                                            price: @js((string) $renewPrice),
                                            yen() { return '¥' + Number(this.price || 0).toLocaleString(); },
                                         }"
                                         @plan-selection-changed.window="changed = $event.detail.changed"
                                         class="pt-4 border-t border-gray-200">
                                        <label for="renew-price" class="block text-sm font-medium text-gray-700 mb-1">
                                            継続の料金
                                            @if ($renewal['month_number'])
                                                <span class="ml-1 text-xs font-normal text-emerald-700">
                                                    {{ $renewal['month_number'] >= 3 ? '3か月目以降' : $renewal['month_number'].'か月目' }}の料金（料金表 ¥{{ number_format($renewal['price']) }}）
                                                </span>
                                            @endif
                                        </label>
                                        <div class="flex flex-wrap items-center gap-2 mb-3">
                                            <span class="text-gray-500">¥</span>
                                            <input type="number" id="renew-price" name="price" form="renew-form" min="0" step="1"
                                                   value="{{ $renewPrice }}" x-model="price"
                                                   class="w-36 rounded-md border-gray-300 shadow-sm text-sm focus:ring-slate-500 focus:border-slate-500">
                                            <span class="text-xs text-gray-500">実際に受け取った金額に直せます</span>
                                        </div>
                                        @error('price')
                                            <p class="text-red-500 text-xs -mt-2 mb-3">{{ $message }}</p>
                                        @enderror
                                        <button type="submit" form="renew-form" :disabled="changed || sending"
                                                @click="if (! confirm(@js($renewLabel) + 'を継続します（' + yen() + ' を受け取りましたか？）。よろしいですか？')) { $event.preventDefault(); return; } $nextTick(() => sending = true)"
                                                class="px-4 py-2 bg-emerald-600 text-white text-sm rounded-md hover:bg-emerald-500 transition
                                                       disabled:bg-gray-300 disabled:cursor-not-allowed">
                                            {{ $renewLabel }}を継続する（<span x-text="yen()">¥{{ number_format((int) $renewPrice) }}</span>）
                                        </button>
                                        <p class="text-xs text-gray-600 mt-2">
                                            継続後の期間：{{ $renewal['start_date']->format('Y/m/d') }} 〜 {{ $renewal['end_date']->format('Y/m/d') }}
                                            （まだ期間内なら今の終了日の翌日から、期限切れなら今日から）
                                        </p>
                                        <p x-show="changed" style="display: none" class="text-xs text-amber-700 mt-1">
                                            下で別のプランを選んでいるため、継続はできません。別のプランに変えるときは「更新する」を押してください。
                                        </p>
                                    </div>
                                @endif
                            </div>
                        @endif
                        {{-- 会員かビジターかを選ぶと、選べる利用タイプだけがプルダウンに出る
                             未設定の人でも、今のプランがあればそのプランから会員／ビジターを決めて表示する --}}
                        @php($currentPlanType = $member->activePlan?->plan->plan_type)
                        <x-member.plan-select :paid="$member->registration_fee_paid ?? ($currentPlanType ? ! $currentPlanType->isForVisitor() : null)"
                                              :plan-type="$currentPlanType?->value"
                                              :category="$member->category"
                                              :price-only-when-changed="true" />

                        {{-- 別のプランに変えるとき：前のプランは基本そのまま売上に残る。入力ミスのときだけチェックして売上から外す --}}
                        @if ($member->activePlan)
                            <div x-data="{ changed: false }" @plan-selection-changed.window="changed = $event.detail.changed"
                                 x-show="changed" style="display: none"
                                 class="mt-4 p-3 rounded-md bg-amber-50 border border-amber-200">
                                <label class="flex items-start gap-2 text-sm text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="void_current_plan" value="1" :disabled="! changed"
                                           @checked(old('void_current_plan'))
                                           class="mt-0.5 rounded border-gray-300 text-amber-600 focus:ring-amber-500">
                                    <span>
                                        今のプラン（{{ $member->activePlan->plan->plan_type->label() }}・¥{{ number_format($member->activePlan->price_paid) }}）は入力ミスなので取り消す
                                        <span class="block text-xs text-gray-500 mt-0.5">
                                            チェックすると、今のプランは売上から外れます。乗り換え（お金を受け取った）ときはチェックしないでください。
                                        </span>
                                    </span>
                                </label>
                            </div>
                        @endif
                    </div>

                    {{-- ボタン --}}
                    <div class="flex justify-between items-center">
                        <a href="{{ route('members.show', $member) }}"
                           class="px-4 py-2 bg-gray-200 text-gray-700 text-sm rounded-md
                                  hover:bg-gray-300 transition">
                            キャンセル
                        </a>
                        <button type="submit"
                                class="px-6 py-2 bg-slate-700 text-white text-sm rounded-md
                                       hover:bg-slate-600 transition font-medium">
                            更新する
                        </button>
                    </div>
                </div>
            </form>

            {{-- 継続ボタン用のフォーム（編集フォームの中にフォームは入れられないので外に置き、ボタンから form="renew-form" で送る） --}}
            @if ($renewal)
                <form id="renew-form" method="POST" action="{{ route('members.plans.renew', $member) }}">
                    @csrf
                </form>
            @endif
        </div>
    </div>
</x-app-layout>