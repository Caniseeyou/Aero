<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
        Silakan verifikasi alamat email Anda melalui tautan yang telah kami kirimkan. Jika email belum masuk, Anda dapat meminta pengiriman ulang di bawah ini.
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 font-medium text-sm text-emerald-600 dark:text-emerald-400">
            Tautan verifikasi baru telah dikirim ke alamat email akun Anda.
        </div>
    @endif

    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-slate-800 flex items-center justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <div>
                <x-primary-button class="bg-emerald-600 hover:bg-emerald-700">
                    Kirim Ulang Email
                </x-primary-button>
            </div>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="text-sm text-gray-600 dark:text-gray-400 hover:text-emerald-600 dark:hover:text-emerald-400 font-medium transition focus:outline-none">
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
