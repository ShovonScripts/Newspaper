<footer class="bg-muted border-t border-line mt-10">
    <div class="max-w-[1280px] mx-auto px-4 sm:px-6 py-10">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            {{-- Col 1: Brand & Editors --}}
            <div class="space-y-3">
                <a href="/" class="inline-block" aria-label="{{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }}">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 64" class="h-10 w-auto" role="img" aria-label="{{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }}">
                        <rect x="0" y="54" width="320" height="3" fill="var(--brand-crimson)" rx="1.5"/>
                        <text x="160" y="42" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-size="40" font-weight="700" letter-spacing="-0.5">
                            <tspan fill="var(--brand-crimson)">Bangla</tspan><tspan class="fill-ink"> Mail</tspan>
                        </text>
                    </svg>
                </a>
                <div class="text-sm text-ink space-y-1">
                    @if (!empty($siteSettings['editor_acting']))
                        <p>ভারপ্রাপ্ত সম্পাদক: <strong class="font-semibold">{{ $siteSettings['editor_acting'] }}</strong></p>
                    @endif
                    @if (!empty($siteSettings['editor_executive']))
                        <p>নির্বাহী সম্পাদক: <strong class="font-semibold">{{ $siteSettings['editor_executive'] }}</strong></p>
                    @endif
                </div>
                <div class="flex items-center gap-2 pt-1">
                    @if (!empty($siteSettings['fb_url']))
                        <a href="{{ $siteSettings['fb_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" class="w-8 h-8 rounded-full border border-line bg-card flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12a10 10 0 1 0-11.6 9.9v-7H7.9V12h2.5V9.8c0-2.5 1.5-3.9 3.8-3.9 1.1 0 2.2.2 2.2.2v2.4h-1.2c-1.2 0-1.6.8-1.6 1.5V12h2.7l-.4 2.9h-2.3v7A10 10 0 0 0 22 12z"/></svg>
                        </a>
                    @endif
                    @if (!empty($siteSettings['youtube_url']))
                        <a href="{{ $siteSettings['youtube_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="YouTube" class="w-8 h-8 rounded-full border border-line bg-card flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8zM9.6 15.6V8.4l6.3 3.6-6.3 3.6z"/></svg>
                        </a>
                    @endif
                    @if (!empty($siteSettings['x_url']))
                        <a href="{{ $siteSettings['x_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="X" class="w-8 h-8 rounded-full border border-line bg-card flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.2 2h3.4l-7.4 8.5L23 22h-6.8l-5.3-7-6.1 7H1.4l7.9-9.1L1 2h7l4.8 6.4L18.2 2zm-1.2 18h1.9L7.1 3.9H5.1L17 20z"/></svg>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Col 2: Contact --}}
            <div>
                <h3 class="text-base font-bold text-ink mb-3 pb-1 border-b border-line inline-block">যোগাযোগ</h3>
                <div class="text-sm text-ink-secondary space-y-1.5">
                    @if (!empty($siteSettings['office_address_bn']))
                        <p>{{ $siteSettings['office_address_bn'] }}</p>
                    @endif
                    @if (!empty($siteSettings['office_phone']))
                        <p>ফোন: <a href="tel:{{ $siteSettings['office_phone'] }}" class="text-ink hover:text-crimson">{{ $siteSettings['office_phone'] }}</a></p>
                    @endif
                    @if (!empty($siteSettings['office_email']))
                        <p>ই-মেইল: <a href="mailto:{{ $siteSettings['office_email'] }}" class="text-ink hover:text-crimson">{{ $siteSettings['office_email'] }}</a></p>
                    @endif
                </div>
            </div>

            {{-- Col 3: Useful Links --}}
            <div>
                <h3 class="text-base font-bold text-ink mb-3 pb-1 border-b border-line inline-block">দরকারি লিংক</h3>
                <ul class="space-y-1.5 text-sm text-ink-secondary">
                    <li><a href="/photo" class="hover:text-crimson transition-colors">ছবিঘর (ফটো গ্যালারি)</a></li>
                    <li><a href="/poll" class="hover:text-crimson transition-colors">অনলাইন জরিপ</a></li>
                    @foreach (($footerPages ?? collect()) as $page)
                        <li>
                            <a href="/page/{{ $page->slug }}" class="hover:text-crimson transition-colors">{{ $page->title_bn }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="mt-8 pt-4 border-t border-line text-center text-xs text-ink-secondary">
            © {{ \App\Support\BanglaHelper::toBnDigits(date('Y')) }} {{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }}। সর্বস্বত্ব সংরক্ষিত।
        </div>
    </div>
</footer>
