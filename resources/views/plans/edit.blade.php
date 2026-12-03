<x-app-layout
background="images/Profile_Details_.webp"
    bgPosition="center bottom"
    bgSize="70%"
>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-gray-800">料金の編集</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-xl mx-auto px-4">
            <div class="bg-white rounded-lg shadow p-6">

                {{-- 変更不可の情報（正体なので表示だけ） --}}
                <p class="text-sm text-gray-500 mb-4">
                    {{ $plan->price_tier->label() }} / {{ $plan->plan_type->label() }}
                </p>

                <form method="POST" action="{{ route('plans.update', $plan) }}">
                    @csrf
                    @method('PUT')

                    @php($isMonthly = $plan->plan_type === \App\Enums\PlanType::MONTHLY)

                    {{-- 料金（月パスは初月の料金） --}}
                    <label class="block text-sm font-medium">{{ $isMonthly ? '初月の料金' : '料金' }}</label>
                    <input type="number" name="price" min="0"
                           value="{{ old('price', $plan->price) }}"
                           class="mt-1 w-full border rounded px-3 py-2">
                    @error('price') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                    {{-- 月パスの継続割：続けて使うと2か月目・3か月目以降は安くなる --}}
                    @if ($isMonthly)
                        <label class="block text-sm font-medium mt-4">2か月目の料金</label>
                        <input type="number" name="price_second_month" min="0"
                               value="{{ old('price_second_month', $plan->price_second_month) }}"
                               placeholder="空欄なら初月と同じ"
                               class="mt-1 w-full border rounded px-3 py-2">
                        @error('price_second_month') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                        <label class="block text-sm font-medium mt-4">3か月目以降の料金</label>
                        <input type="number" name="price_from_third_month" min="0"
                               value="{{ old('price_from_third_month', $plan->price_from_third_month) }}"
                               placeholder="空欄なら2か月目と同じ"
                               class="mt-1 w-full border rounded px-3 py-2">
                        @error('price_from_third_month') <p class="text-red-500 text-xs">{{ $message }}</p> @enderror

                        <p class="mt-2 text-xs text-gray-500">
                            前の月パスが切れてから{{ config('members.monthly_renewal_grace_days') }}日以内に次の月パスを始めると「続けている」とみなし、2か月目・3か月目以降の料金になります。
                        </p>
                    @endif

                    {{-- 有効フラグ：hidden とチェックボックスのセット --}}
                    <div class="mt-4">
                        <input type="hidden" name="is_active" value="0">
                        <label>
                            <input type="checkbox" name="is_active" value="1"
                                   @checked(old('is_active', $plan->is_active))>
                            有効にする
                        </label>
                    </div>

                    <div class="mt-6 flex justify-between">
                        <a href="{{ route('plans.index') }}" class="text-gray-500">← 戻る</a>
                        <button type="submit"
                                class="bg-slate-800 text-white px-4 py-2 rounded">保存</button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</x-app-layout>