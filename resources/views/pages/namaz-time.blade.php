@extends('layouts.app')

@section('content')
    <div class="py-6">
        <div class="section-heading mb-4">
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">নামাজের সময়সূচি — {{ $selectedDistrict->name_bn }}</h1>
        </div>

        {{-- Divisional Quick Pills --}}
        <div class="flex flex-wrap items-center gap-2 mb-6">
            @foreach ($quickDistricts as $qd)
                <a
                    href="/namaz-time?district={{ $qd->slug }}"
                    class="px-3 py-1.5 rounded-full text-xs font-medium border transition-colors {{ $selectedDistrict->slug === $qd->slug ? 'bg-crimson text-white border-crimson' : 'bg-muted text-ink border-line hover:border-crimson hover:text-crimson' }}"
                >
                    {{ $qd->name_bn }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Expanded Live Countdown Widget --}}
            <div class="lg:col-span-5">
                <div
                    data-island="PrayerTimeWidget"
                    data-props='@json(["initial" => $initial, "compact" => false, "districts" => $districts])'
                >
                    <div class="p-6 border border-line rounded-lg bg-card">
                        <p class="text-sm font-bold text-ink">{{ $selectedDistrict->name_bn }} নামাজের সময়সূচি</p>
                    </div>
                </div>
            </div>

            {{-- 7-Day Timetable --}}
            <div class="lg:col-span-7">
                <div class="rounded-lg border border-line bg-card overflow-hidden">
                    <div class="px-4 py-3 bg-muted border-b border-line">
                        <h2 class="text-base font-bold text-ink">আগামী ৭ দিনের সময়সূচি ({{ $selectedDistrict->name_bn }})</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-xs sm:text-[13px] text-left whitespace-nowrap">
                            <thead class="bg-nav-charcoal text-white text-xs">
                                <tr>
                                    <th class="px-2.5 py-2.5">তারিখ</th>
                                    <th class="px-2 py-2.5">ফজর</th>
                                    <th class="px-2 py-2.5">সূর্যোদয়</th>
                                    <th class="px-2 py-2.5">জোহর</th>
                                    <th class="px-2 py-2.5">আসর</th>
                                    <th class="px-2 py-2.5">মাগরিব</th>
                                    <th class="px-2 py-2.5">ইশা</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($weekSchedule as $rowIdx => $day)
                                    @php
                                        $byKey = collect($day['times'])->keyBy('key');
                                    @endphp
                                    <tr class="{{ $rowIdx === 0 ? 'bg-special-cream font-semibold' : 'hover:bg-muted/40' }}">
                                        <td class="px-2.5 py-2.5 text-ink">
                                            {{ preg_replace('/^[^,]+,\s*/u', '', preg_replace('/,\s*\S+$/u', '', $day['date_bn'])) }}
                                            @if ($rowIdx === 0)
                                                <span class="ml-1 text-[10px] px-1.5 py-0.5 rounded bg-crimson text-white">আজ</span>
                                            @endif
                                        </td>
                                        <td class="px-2 py-2.5 text-ink">{{ $byKey['fajr']['time_bn'] ?? '' }}</td>
                                        <td class="px-2 py-2.5 text-ink-secondary">{{ $byKey['sunrise']['time_bn'] ?? '' }}</td>
                                        <td class="px-2 py-2.5 text-ink">{{ $byKey['dhuhr']['time_bn'] ?? '' }}</td>
                                        <td class="px-2 py-2.5 text-ink">{{ $byKey['asr']['time_bn'] ?? '' }}</td>
                                        <td class="px-2 py-2.5 text-ink">{{ $byKey['maghrib']['time_bn'] ?? '' }}</td>
                                        <td class="px-2 py-2.5 text-ink">{{ $byKey['isha']['time_bn'] ?? '' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
