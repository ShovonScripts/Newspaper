@extends('layouts.admin')
@section('title', 'সাইট সেটিংস')
@section('header', 'সাইট সেটিংস ও সিস্টেম টুলস')
@section('content')
    {{-- Tab Buttons --}}
    <div class="flex flex-wrap gap-2 text-xs font-semibold border-b border-line pb-3">
        @foreach ($schema as $tabKey => $section)
            <button type="button" data-tab-btn="{{ $tabKey }}" onclick="switchSettingsTab('{{ $tabKey }}')" class="settings-tab-btn px-3.5 py-2 rounded-md border cursor-pointer {{ $loop->first ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson' }}">
                {{ $section['title'] }}
            </button>
        @endforeach
        <button type="button" data-tab-btn="system" onclick="switchSettingsTab('system')" class="settings-tab-btn px-3.5 py-2 rounded-md border cursor-pointer bg-card border-line text-ink hover:border-crimson">
            সিস্টেম টুলস
        </button>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST" class="max-w-4xl">
        @csrf @method('PUT')
        @foreach ($schema as $tabKey => $section)
            <div data-tab-panel="{{ $tabKey }}" class="settings-panel rounded-lg border border-line bg-card p-6 space-y-4 {{ $loop->first ? '' : 'hidden' }}">
                <h2 class="text-base font-bold text-ink border-b border-line pb-2">{{ $section['title'] }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($section['fields'] as $key => $meta)
                        <div class="{{ in_array($key, ['meta_description', 'meta_keywords', 'office_address_bn', 'izooto_script'], true) ? 'sm:col-span-2' : '' }}">
                            <label class="block text-xs font-bold mb-1">{{ $meta['label'] }}</label>
                            @if (($meta['type'] ?? 'text') === 'color')
                                @php $colorVal = old('settings.'.$key, $values[$key] ?? ($meta['placeholder'] ?? '#D4232A')) ?: '#D4232A'; @endphp
                                <div class="flex items-center gap-2">
                                    <input
                                        type="color"
                                        id="picker-{{ $key }}"
                                        value="{{ preg_match('/^#[0-9A-Fa-f]{6}$/', $colorVal) ? $colorVal : '#D4232A' }}"
                                        oninput="document.getElementById('input-{{ $key }}').value = this.value.toUpperCase()"
                                        class="w-10 h-9 rounded border border-line bg-surface p-0.5 cursor-pointer"
                                    >
                                    <input
                                        type="text"
                                        id="input-{{ $key }}"
                                        name="settings[{{ $key }}]"
                                        value="{{ old('settings.'.$key, $values[$key] ?? '') }}"
                                        placeholder="{{ $meta['placeholder'] ?? '#D4232A' }}"
                                        oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)){document.getElementById('picker-{{ $key }}').value=this.value;}"
                                        class="flex-1 h-9 rounded border border-line bg-surface px-3 text-sm font-mono"
                                    >
                                </div>
                            @else
                                <input
                                    type="text"
                                    name="settings[{{ $key }}]"
                                    value="{{ old('settings.'.$key, $values[$key] ?? '') }}"
                                    placeholder="{{ $meta['placeholder'] ?? '' }}"
                                    class="w-full h-9 rounded border border-line bg-surface px-3 text-sm"
                                >
                            @endif
                            <span class="text-[10px] text-ink-secondary font-mono">{{ $key }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="pt-2">
                    <button type="submit" class="px-6 py-2.5 rounded-md bg-crimson text-white text-sm font-bold hover:bg-crimson-hover cursor-pointer">
                        সেটিংস সংরক্ষণ করুন
                    </button>
                </div>
            </div>
        @endforeach
    </form>

    {{-- System Tools & Brand Assets Tab --}}
    <div data-tab-panel="system" class="settings-panel hidden max-w-4xl space-y-5">
        @php
            $customLogoPath = ltrim((string) ($values['custom_logo_path'] ?? ''), '/');
            $hasCustomLogo = $customLogoPath !== '' && is_file(public_path($customLogoPath));
            $customFavPath = ltrim((string) ($values['favicon_path'] ?? ''), '/');
            $hasCustomFav = $customFavPath !== '' && is_file(public_path($customFavPath));
        @endphp
        <div class="rounded-lg border border-line bg-card p-6 space-y-4">
            <h2 class="text-base font-bold border-b border-line pb-2">ব্র্যান্ড লোগো, ফেভিকন ও OG ব্যানার স্ট্রিপ আপলোড</h2>

            <div class="flex flex-wrap items-center gap-6 p-4 rounded-md bg-muted border border-line">
                <div>
                    <p class="text-[11px] font-semibold text-ink-secondary mb-1.5">বর্তমান লোগো প্রিভিউ</p>
                    @include('components.brand-logo', ['size' => 'md', 'settings' => $values])
                </div>
                @if ($hasCustomFav)
                    <div class="border-l border-line pl-6">
                        <p class="text-[11px] font-semibold text-ink-secondary mb-1.5">বর্তমান ফেভিকন</p>
                        <img src="{{ asset($customFavPath) }}" alt="Favicon" class="w-8 h-8 object-contain rounded border border-line bg-surface p-0.5">
                    </div>
                @endif
            </div>

            <form action="{{ route('admin.settings.brand-assets') }}" method="POST" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">লোগো (SVG/PNG/WebP, সর্বোচ্চ ১MB)</label>
                    <input type="file" name="logo" accept=".svg,.png,.webp,image/svg+xml,image/png,image/webp" class="text-xs w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">ফেভিকন (PNG/ICO/SVG, সর্বোচ্চ ৫১২KB)</label>
                    <input type="file" name="favicon" accept=".png,.ico,.svg,image/png,image/x-icon,image/svg+xml" class="text-xs w-full">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">OG ব্যানার স্ট্রিপ (PNG 1200×90)</label>
                    <input type="file" name="og_banner_strip" accept="image/png" class="text-xs w-full">
                </div>
                <div class="sm:col-span-3 flex flex-wrap items-center gap-3">
                    <button type="submit" class="px-5 py-2 rounded bg-crimson text-white text-sm font-bold cursor-pointer">ব্র্যান্ড অ্যাসেট আপলোড</button>
                    @if ($hasCustomLogo)
                        <button type="submit" name="reset_logo" value="1" onclick="return confirm('ডিফল্ট SVG লোগোতে ফিরে যাবেন?')" class="px-4 py-2 rounded border border-line bg-muted text-xs font-bold hover:border-crimson hover:text-crimson cursor-pointer">
                            ডিফল্ট লোগোতে ফিরুন
                        </button>
                    @endif
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="rounded-lg border border-line bg-card p-6 space-y-3">
                <h2 class="text-sm font-bold border-b border-line pb-2">ক্যাশ ও রক্ষণাবেক্ষণ</h2>
                <form action="{{ route('admin.cache.clear') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded bg-nav-charcoal text-white text-xs font-bold hover:bg-crimson cursor-pointer">
                        অ্যাপ্লিকেশন ক্যাশ পরিষ্কার করুন
                    </button>
                </form>
                <form action="{{ route('admin.system.clear-image-cache') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded border border-line bg-muted text-xs font-bold hover:border-crimson hover:text-crimson cursor-pointer">
                        রিসাইজড ইমেজ ক্যাশ পরিষ্কার করুন ({{ \App\Support\BanglaHelper::toBnDigits($imageCacheCount) }}টি ফাইল)
                    </button>
                </form>
                <form action="{{ route('admin.system.run-scheduler') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full py-2 rounded border border-line bg-muted text-xs font-bold hover:border-crimson hover:text-crimson cursor-pointer">
                        শিডিউলড পাবলিশার এখনই চালান
                    </button>
                </form>
            </div>

            <div class="rounded-lg border border-line bg-card p-6 space-y-2 text-xs">
                <h2 class="text-sm font-bold border-b border-line pb-2">এনভায়রনমেন্ট তথ্য</h2>
                <p class="flex justify-between"><span class="text-ink-secondary">PHP Version</span><span class="font-mono">{{ $systemInfo['php_version'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">Laravel</span><span class="font-mono">{{ $systemInfo['laravel_version'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">Environment</span><span class="font-mono">{{ $systemInfo['app_env'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">Cache Driver</span><span class="font-mono">{{ $systemInfo['cache_driver'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">Session Driver</span><span class="font-mono">{{ $systemInfo['session_driver'] }}</span></p>
                <p class="flex justify-between"><span class="text-ink-secondary">Database</span><span class="font-mono">{{ $systemInfo['db_driver'] }}</span></p>
                <div class="pt-2 border-t border-line">
                    <p class="font-bold mb-1">cPanel Cron Job:</p>
                    <code class="block p-2 rounded bg-muted text-[10px] break-all">* * * * * cd /home/USER/newspaper_app && php artisan schedule:run >> /dev/null 2>&1</code>
                </div>
            </div>
        </div>
    </div>

    <script>
        function switchSettingsTab(tab) {
            document.querySelectorAll('.settings-panel').forEach((p) => {
                p.classList.toggle('hidden', p.dataset.tabPanel !== tab);
            });
            document.querySelectorAll('.settings-tab-btn').forEach((b) => {
                const active = b.dataset.tabBtn === tab;
                b.className = 'settings-tab-btn px-3.5 py-2 rounded-md border cursor-pointer ' +
                    (active ? 'bg-crimson text-white border-crimson' : 'bg-card border-line text-ink hover:border-crimson');
            });
        }
    </script>
@endsection
