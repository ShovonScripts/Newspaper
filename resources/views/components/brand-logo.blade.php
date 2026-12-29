@php
    $logoSettings = $settings ?? ($siteSettings ?? []);
    $siteNameBn = $logoSettings['site_name_bn'] ?? config('news.brand.name_bn', 'বাংলা মেইল');
    $siteNameEn = trim((string) ($logoSettings['site_name_en'] ?? 'Bangla Mail'));
    if ($siteNameEn === '') {
        $siteNameEn = 'Bangla Mail';
    }
    $parts = explode(' ', $siteNameEn, 2);
    $firstWord = $parts[0];
    $restWords = $parts[1] ?? '';

    $heightClass = match ($size ?? 'md') {
        'lg' => 'h-12',
        'sm' => 'h-8',
        default => 'h-10',
    };

    $customLogoPath = ltrim((string) ($logoSettings['custom_logo_path'] ?? ''), '/');
    $hasCustomLogo = $customLogoPath !== '' && is_file(public_path($customLogoPath));
@endphp

@if ($hasCustomLogo)
    <img
        src="{{ asset($customLogoPath) }}"
        alt="{{ $siteNameBn }}"
        class="{{ $heightClass }} w-auto object-contain {{ ($center ?? false) ? 'mx-auto' : '' }}"
    >
@else
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 64" class="{{ $heightClass }} w-auto {{ ($center ?? false) ? 'mx-auto' : '' }}" role="img" aria-label="{{ $siteNameBn }}">
        <rect x="0" y="54" width="320" height="3" fill="var(--brand-crimson)" rx="1.5"/>
        <text x="160" y="42" text-anchor="middle" font-family="Georgia, 'Times New Roman', serif" font-size="40" font-weight="700" letter-spacing="-0.5">
            <tspan fill="var(--brand-crimson)">{{ $firstWord }}</tspan>@if ($restWords !== '')<tspan class="fill-ink"> {{ $restWords }}</tspan>@endif
        </text>
    </svg>
@endif
