<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
        Masukkan alamat email akun Anda untuk menerima tautan pengaturan ulang kata sandi.
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf

        <div>
            <x-input-label for="email" :value="__('Alamat Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus placeholder="nama@email.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6 pt-4 border-t border-gray-100 dark:border-slate-800">
            <a class="no-underline text-sm text-gray-600 dark:text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 font-medium transition" href="{{ route('login') }}">
                Kembali ke Login
            </a>

            <x-primary-button class="bg-emerald-600 hover:bg-emerald-700">
                Kirim Tautan
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>