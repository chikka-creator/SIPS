<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-ink">Masuk</h1>
        <p class="mt-1 text-sm text-muted">Pengajuan dan persetujuan surat kegiatan {{ \App\Models\Setting::getValue('school_name', 'SMKN 1 Surabaya') }}.</p>
    </div>

    <!-- Session Status -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Email atau Username -->
        <div>
            <x-input-label for="email" value="Email atau Username" />
            <x-text-input id="email" class="block mt-1 w-full" type="text" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Kata Sandi -->
        <div class="mt-4">
            <x-input-label for="password" value="Kata Sandi" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="current-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Ingat Saya -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-line text-brand focus:ring-brand" name="remember">
                <span class="ms-2 text-sm text-muted">Ingat saya</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            @if (Route::has('password.request'))
                <a class="underline text-sm text-muted hover:text-ink rounded focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand" href="{{ route('password.request') }}">
                    Lupa kata sandi?
                </a>
            @endif

            <x-primary-button class="ms-3">
                Masuk
            </x-primary-button>
        </div>

        <p class="mt-6 text-center text-sm text-muted">
            Akun dibuat oleh admin sekolah. Hubungi admin bila Anda belum memiliki akun.
        </p>
    </form>
</x-guest-layout>
