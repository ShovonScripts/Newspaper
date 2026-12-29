<footer class="bg-muted border-t border-line mt-10">
    <div class="max-w-[1280px] mx-auto px-4 sm:px-6 py-10">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            {{-- Col 1: Brand & Editors --}}
            <div class="space-y-3">
                <a href="/" class="inline-block" aria-label="{{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }}">
                    @include('components.brand-logo', ['size' => 'md', 'settings' => $siteSettings ?? []])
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
                    @if (!empty($siteSettings['linkedin_url']))
                        <a href="{{ $siteSettings['linkedin_url'] }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" class="w-8 h-8 rounded-full border border-line bg-card flex items-center justify-center text-ink-secondary hover:text-crimson hover:border-crimson transition-colors">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.4 20.4h-3.6v-5.6c0-1.3 0-3-1.8-3s-2.1 1.4-2.1 2.9v5.7H9.3V9h3.4v1.6h.1c.5-.9 1.6-1.9 3.4-1.9 3.6 0 4.3 2.4 4.3 5.5v6.2zM5.3 7.4a2.1 2.1 0 1 1 0-4.2 2.1 2.1 0 0 1 0 4.2zM7.1 20.4H3.5V9h3.6v11.4z"/></svg>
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
                <div class="grid grid-cols-2 gap-x-4 gap-y-1.5 text-sm text-ink-secondary">
                    <ul class="space-y-1.5">
                        <li><a href="/latest-news" class="hover:text-crimson transition-colors">সর্বশেষ খবর</a></li>
                        <li><a href="/photo" class="hover:text-crimson transition-colors">ছবিঘর</a></li>
                        <li><a href="/poll" class="hover:text-crimson transition-colors">অনলাইন জরিপ</a></li>
                        <li><a href="/country-map" class="hover:text-crimson transition-colors">জেলার খবর</a></li>
                        <li><a href="/namaz-time" class="hover:text-crimson transition-colors">নামাজের সময়</a></li>
                        <li><a href="/calendar" class="hover:text-crimson transition-colors">ক্যালেন্ডার</a></li>
                    </ul>
                    <ul class="space-y-1.5">
                        <li><a href="/archive" class="hover:text-crimson transition-colors">সংবাদ আর্কাইভ</a></li>
                        <li><a href="/converter" class="hover:text-crimson transition-colors">বাংলা কনভার্টার</a></li>
                        <li><a href="/rss/rss.xml" class="hover:text-crimson transition-colors">RSS ফিড</a></li>
                        @foreach (($footerPages ?? collect()) as $page)
                            <li>
                                <a href="/page/{{ $page->slug }}" class="hover:text-crimson transition-colors">{{ $page->title_bn }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="mt-8 pt-4 border-t border-line text-center text-xs text-ink-secondary">
            @if (!empty($siteSettings['copyright_bn']))
                {{ $siteSettings['copyright_bn'] }}
            @else
                © {{ \App\Support\BanglaHelper::toBnDigits(date('Y')) }} {{ $siteSettings['site_name_bn'] ?? 'বাংলা মেইল' }}। সর্বস্বত্ব সংরক্ষিত।
            @endif
        </div>
    </div>
</footer>
