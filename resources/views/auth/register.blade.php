<x-guest-layout>
    <form method="POST" action="{{ route('register') }}" novalidate>
        @csrf

        <!-- Nama Lengkap -->
        <div>
            <x-input-label for="name" :value="__('Nama')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" placeholder="Nama lengkap" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Alamat Email -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Alamat Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" placeholder="contoh@email.com" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Kata Sandi -->
        <div class="mt-4" x-data="{ showPass: false }">
            <x-input-label for="password" :value="__('Kata Sandi')" />

            <div class="relative flex items-center mt-1 border border-gray-300 dark:border-slate-700 dark:bg-slate-950 rounded-md shadow-sm focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500">
                <x-text-input id="password"
                    class="block w-full border-0 shadow-none focus:ring-0 rounded-md"
                    style="padding-right: 2.75rem;"
                    x-bind:type="showPass ? 'text' : 'password'"
                    name="password"
                    required autocomplete="new-password"
                    placeholder="Minimal 8 karakter" />

                <button type="button" @click="showPass = !showPass" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-emerald-600 focus:outline-none">
                    <svg x-show="!showPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showPass" class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.02 10.02 0 013.122-.387c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m-1.503 1.205L3 3l18 18" />
                    </svg>
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Konfirmasi Kata Sandi -->
        <div class="mt-4" x-data="{ showConfirmPass: false }">
            <x-input-label for="password_confirmation" :value="__('Konfirmasi Kata Sandi')" />

            <div class="relative flex items-center mt-1 border border-gray-300 dark:border-slate-700 dark:bg-slate-950 rounded-md shadow-sm focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500">
                <x-text-input id="password_confirmation"
                    class="block w-full border-0 shadow-none focus:ring-0 rounded-md"
                    style="padding-right: 2.75rem;"
                    x-bind:type="showConfirmPass ? 'text' : 'password'"
                    name="password_confirmation"
                    required autocomplete="new-password"
                    placeholder="Ulangi kata sandi" />

                <button type="button" @click="showConfirmPass = !showConfirmPass" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-400 hover:text-emerald-600 focus:outline-none">
                    <svg x-show="!showConfirmPass" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg x-show="showConfirmPass" class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="display: none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858-5.908a10.02 10.02 0 013.122-.387c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m-1.503 1.205L3 3l18 18" />
                    </svg>
                </button>
            </div>

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between mt-6 pt-4 border-t border-gray-100 dark:border-slate-800">
            <!-- Link Sudah Punya Akun -->
            <a class="no-underline text-sm text-gray-600 dark:text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 font-medium transition" href="{{ route('login') }}">
                Sudah punya akun?
            </a>

            <!-- Tombol Daftar -->
            <x-primary-button class="ms-4 bg-emerald-600 hover:bg-emerald-700">
                Daftar
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>