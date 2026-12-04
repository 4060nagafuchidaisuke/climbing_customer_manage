<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- 名前・メールアドレスは管理者がスタッフ管理画面で変える --}}
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl text-sm text-gray-700 space-y-1">
                    <p>スタッフコード：<span class="font-medium">{{ $user->staff_code }}</span></p>
                    <p>名前：<span class="font-medium">{{ $user->name }}</span></p>
                    <p class="text-xs text-gray-500">名前やメールアドレスを変えるときは、管理者に頼んでください。</p>
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
