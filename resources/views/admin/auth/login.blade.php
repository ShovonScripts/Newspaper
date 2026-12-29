<!DOCTYPE html>
<html lang="bn">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>অ্যাডমিন লগইন | {{ config('news.brand.name_bn', 'বাংলা মেইল') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-muted flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-card border border-line rounded-xl shadow-lg p-8">
        <div class="text-center mb-6">
            <h1 class="text-3xl font-bold tracking-tight">
                <span class="text-crimson">Bangla</span> <span class="text-ink">Mail</span>
            </h1>
            <p class="mt-1 text-sm text-ink-secondary">সম্পাদকীয় অ্যাডমিন প্যানেল</p>
        </div>

        @if ($errors->any())
            <div class="mb-4 px-3.5 py-2.5 rounded bg-red-50 border border-red-300 text-red-700 text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.login.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-bold text-ink mb-1">ই-মেইল</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full h-10 rounded border border-line bg-surface px-3 text-sm text-ink">
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-ink mb-1">পাসওয়ার্ড</label>
                <input id="password" type="password" name="password" required class="w-full h-10 rounded border border-line bg-surface px-3 text-sm text-ink">
            </div>

            <label class="flex items-center gap-2 text-xs text-ink-secondary cursor-pointer">
                <input type="checkbox" name="remember" class="accent-crimson">
                আমাকে মনে রাখুন
            </label>

            <button type="submit" class="w-full h-10 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover transition-colors cursor-pointer">
                লগইন করুন
            </button>
        </form>

        <p class="mt-6 text-center text-xs text-ink-secondary">
            <a href="/" class="hover:text-crimson">← মূল ওয়েবসাইটে ফিরে যান</a>
        </p>
    </div>
</body>
</html>
