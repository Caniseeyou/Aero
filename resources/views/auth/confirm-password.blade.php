<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
        Area ini memerlukan konfirmasi keamanan. Masukkan kata sandi Anda untuk melanjutkan.
    </div>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Kata Sandi')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end mt-5 pt-4 border-t border-gray-100 dark:border-slate-800">
            <x-primary-button class="bg-emerald-600 hover:bg-emerald-700">
                Konfirmasi
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
