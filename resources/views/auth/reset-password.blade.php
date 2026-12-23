<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Kata Sandi - Sleman Akses</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-body min-h-screen flex items-center justify-center p-6 bg-[var(--color-background)]"
    style="background-image: url('/landing-putih.svg'); background-size: cover; background-position: center;">
    <div class="card-solid p-8 md:p-10 w-full max-w-md">
        <div class="mb-6 text-center">
            <h2 class="text-2xl font-black text-primary-heading mb-2">Atur Ulang Kata Sandi</h2>
            <p class="text-sm text-[var(--color-text-muted)]">Masukkan kata sandi baru untuk akun Sleman Akses Anda.</p>
        </div>

        @if ($errors->any())
            <div class="bg-red-100 border-2 border-red-400 text-red-700 px-4 py-3 rounded-xl mb-5 text-sm font-bold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ url('/reset-password') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="block text-sm font-bold mb-2 text-[var(--color-text-primary)]" for="email">Email</label>
                <input type="email" name="email" id="email" class="input-solid" value="{{ old('email', $email) }}" required>
            </div>
            <div>
                <label class="block text-sm font-bold mb-2 text-[var(--color-text-primary)]" for="password">Kata Sandi Baru</label>
                <input type="password" name="password" id="password" class="input-solid" minlength="8" required>
            </div>
            <div>
                <label class="block text-sm font-bold mb-2 text-[var(--color-text-primary)]" for="password_confirmation">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" id="password_confirmation" class="input-solid" minlength="8" required>
            </div>
            <div class="pt-2">
                <button type="submit" class="btn-primary-solid w-full text-center">Simpan Kata Sandi</button>
            </div>
            <div class="text-center pt-2">
                <a href="{{ route('login') }}" class="text-sm font-bold text-[var(--color-primary)] hover:underline">Kembali ke Login</a>
            </div>
        </form>
    </div>
</body>
</html>
