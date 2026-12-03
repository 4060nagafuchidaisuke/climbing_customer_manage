<x-app-layout
background="images/Profile_Details_.webp"
    bgPosition="center bottom"
    bgSize="70%"
>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800">
            {{ $heading }} の契約明細
        </h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <a href="{{ route('sales.index') }}" class="text-sky-600 hover:underline">← 集計に戻る</a>

        <div class="mt-4 bg-white/90 rounded-2xl shadow overflow-hidden">
            <table class="w-full text-sm">
                <thead>
                    <tr>
                        <th class="px-6 py-3 text-left">会員</th>
                        <th class="px-6 py-3 text-left">プラン</th>
                        <th class="px-6 py-3 text-right">金額</th>
                        <th class="px-6 py-3 text-left">支払日</th>
                        <th class="px-6 py-3 text-left">利用期間</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($details as $mp)
                        <tr>
                            <td class="px-6 py-4">{{ $mp->member->full_name }}</td>
                            <td class="px-6 py-4">
                                {{ $mp->plan->plan_type->label() }}
                                {{-- 乗り換えたプランも、お金は受け取っているので売上に入る --}}
                                @if ($mp->cancelled_at)
                                    <span class="ml-1 text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">乗り換え済み</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">¥{{ number_format($mp->price_paid) }}</td>
                            <td class="px-6 py-4">{{ $mp->paid_at?->format('Y/m/d H:i') }}</td>
                            <td class="px-6 py-4 text-gray-600">
                                {{ $mp->start_date->format('Y/m/d') }}{{ $mp->end_date ? ' 〜 '.$mp->end_date->format('Y/m/d') : '' }}
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-4 text-center text-gray-500">明細なし</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>