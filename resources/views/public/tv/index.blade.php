<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Shalat & TV Display - {{ $mosque->name ?? 'Masjid' }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="{{ asset('css/tv.css') }}?v={{ filemtime(public_path('css/tv.css')) }}" rel="stylesheet" type="text/css" />
</head>
<body>
    @php
        $isFridayActive = $isFridayMode ?? false;
        $iqomahMap = $tvSettings['iqomah_minutes'] ?? [
            'subuh' => 10, 'dzuhur' => 10, 'ashar' => 10, 'maghrib' => 7, 'isya' => 10,
        ];
        $prayers = [
            ['key' => 'subuh', 'name' => 'Subuh', 'time' => $prayerTimes['subuh'] ?? '04:07', 'iqomah' => '+' . ((int) ($iqomahMap['subuh'] ?? 10)) . 'm', 'svg' => '<img src="/images/tv/Fajr.png" class="prayer-icon" alt="" />'],
            ['key' => 'syuruq', 'name' => 'Syuruq', 'time' => $prayerTimes['terbit'] ?? ($prayerTimes['syuruq'] ?? '05:26'), 'iqomah' => null, 'svg' => '<img src="/images/tv/Shurq.png" class="prayer-icon" alt="" />'],
            ['key' => 'dzuhur', 'name' => ($isFridayActive ? 'Jumat' : 'Dzuhur'), 'time' => $prayerTimes['dzuhur'] ?? '11:46', 'iqomah' => ($isFridayActive ? 'Khutbah' : ('+' . ((int) ($iqomahMap['dzuhur'] ?? 10)) . 'm')), 'svg' => '<img src="/images/tv/Dhuhr.png" class="prayer-icon" alt="" />'],
            ['key' => 'ashar', 'name' => 'Ashar', 'time' => $prayerTimes['ashar'] ?? '15:11', 'iqomah' => '+' . ((int) ($iqomahMap['ashar'] ?? 10)) . 'm', 'svg' => '<img src="/images/tv/Asr.png" class="prayer-icon" alt="" />'],
            ['key' => 'maghrib', 'name' => 'Maghrib', 'time' => $prayerTimes['maghrib'] ?? '18:00', 'iqomah' => '+' . ((int) ($iqomahMap['maghrib'] ?? 7)) . 'm', 'svg' => '<img src="/images/tv/Maghrib.png" class="prayer-icon" alt="" />'],
            ['key' => 'isya', 'name' => 'Isya', 'time' => $prayerTimes['isya'] ?? '19:15', 'iqomah' => '+' . ((int) ($iqomahMap['isya'] ?? 10)) . 'm', 'svg' => '<img src="/images/tv/Isya.png" class="prayer-icon" alt="" />'],
        ];

        $effective = $effectiveMode ?? 'normal';
        $isSpotlightMode = in_array($effective, ['kajian', 'jumat'], true);
        $kajianSp = $spotlight['kajian'] ?? [];
        $jumatSp = $spotlight['jumat'] ?? [];
        $contactBadge = $spotlight['contact_badge'] ?? [];
        $activeSp = $effective === 'jumat' ? $jumatSp : $kajianSp;
        $activePortraitUrl = $effective === 'jumat'
            ? ($jumatSp['khatib_photo_url'] ?? null)
            : ($kajianSp['speaker_photo_url'] ?? null);
        $activeRoleLabel = $effective === 'jumat'
            ? 'Khatib'
            : ($kajianSp['speaker_role'] ?? 'Pemateri');
        $activeSpeakerName = $effective === 'jumat'
            ? ($jumatSp['khatib_name'] ?? 'Dr. K.H. M. Quraish Shihab')
            : ($kajianSp['speaker_name'] ?? 'Ustadz Pemateri Tamu');
        $hasFinanceData = isset($financeSummary) && !empty($financeSummary) && (($financeSummary['has_transactions'] ?? false) || ($financeSummary['income'] ?? 0) > 0 || ($financeSummary['expense'] ?? 0) > 0);
    @endphp

    <div id="tvCanvas" data-active-mode="{{ $activeMode ?? 'normal' }}" data-effective-mode="{{ $effective }}">
        <!-- Offline Indicator -->
        <div id="offlineIndicator">● Mode Luring — Menampilkan Jadwal Tersimpan</div>

        <!-- Unmute Hint for Audio -->
        @if(isset($tvSettings['sound_enabled']) && $tvSettings['sound_enabled'])
            <div id="unmuteHint">
                🔊 Klik di mana saja untuk mengaktifkan suara alarm
            </div>
        @endif

        <!-- Fullscreen Poster Mode Hening (Adzan → Iqomah → Shalat / Khutbah Selesai) -->
        <div id="fullscreenOverlay" data-overlay-state="adzan">
            <div id="overlayContent" class="hening-poster">
                <div class="hening-top-badge">🔇 MODE HENING MASJID</div>

                <div class="hening-icons-row" aria-hidden="true">
                    <div class="hening-icon-card">
                        <div class="hening-icon-circle is-quiet">
                            <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 24h10l14-12v40L22 40H12a2 2 0 0 1-2-2V26a2 2 0 0 1 2-2z"/>
                                <line x1="46" y1="22" x2="58" y2="42"/>
                                <line x1="58" y1="22" x2="46" y2="42"/>
                            </svg>
                        </div>
                        <span>Tidak Bersuara</span>
                    </div>
                    <div class="hening-icon-card">
                        <div class="hening-icon-circle is-phone">
                            <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="19" y="8" width="26" height="48" rx="5"/>
                                <line x1="30" y1="48" x2="34" y2="48"/>
                                <line x1="10" y1="12" x2="54" y2="52" stroke-width="4.5"/>
                            </svg>
                        </div>
                        <span>Silent / Matikan HP</span>
                    </div>
                    <div class="hening-icon-card">
                        <div class="hening-icon-circle is-saf">
                            <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="18" cy="18" r="6"/>
                                <circle cx="32" cy="18" r="6"/>
                                <circle cx="46" cy="18" r="6"/>
                                <path d="M10 44c0-7 3.5-12 8-12s8 5 8 12"/>
                                <path d="M24 44c0-7 3.5-12 8-12s8 5 8 12"/>
                                <path d="M38 44c0-7 3.5-12 8-12s8 5 8 12"/>
                                <line x1="8" y1="52" x2="56" y2="52"/>
                            </svg>
                        </div>
                        <span>Rapatkan Shaf</span>
                    </div>
                </div>

                <h1 id="heningHeadline" class="hening-headline">HARAP TENANG &amp; TIDAK BERSUARA</h1>
                <p id="overlayMessage" class="hening-subcopy">Silakan bersiap untuk menunaikan shalat berjamaah dengan khusyuk.</p>

                <div class="hening-phase-box">
                    <div class="hening-phase-meta">
                        <span id="overlayPill" class="overlay-pill">SAATNYA ADZAN</span>
                        <h2 id="overlayTitle" class="overlay-title">WAKTU ADZAN SUBUH</h2>
                    </div>
                    <div id="overlayTimer" class="overlay-timer">03:00</div>
                </div>

                <div id="overlayNotice" class="overlay-notice">Mode Hening aktif otomatis sejak Adzan hingga rangkaian Shalat selesai</div>
            </div>
        </div>

        <div class="tv-wrapper">
            <!-- Left Sidebar: Dual Mode (Prayer Schedule List vs Spotlight Speaker/Khatib Stack) -->
            <div class="tv-sidebar">
                <!-- Standard 6 Prayer Rows -->
                <div class="sidebar-prayers-view">
                    @foreach($prayers as $p)
                        <div data-prayer-key="{{ $p['key'] }}" data-prayer-time="{{ $p['time'] }}" class="card card-prayer">
                            <div class="card-body">
                                <div class="prayer-row-top">
                                    <p class="prayer">{{ $p['name'] }}</p>
                                    {!! $p['svg'] !!}
                                </div>
                                <div class="prayer-row-bottom">
                                    <p class="prayer-time-text">{{ $p['time'] }}</p>
                                    @if($p['iqomah'])
                                        <span class="iqomah-badge" data-iqomah-key="{{ $p['key'] }}">{{ $p['iqomah'] }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Spotlight Sidebar (Visible in kajian & jumat modes) -->
                <div class="sidebar-spotlight-view" id="spotlightSidebar">
                    <!-- Portrait Photo Slot -->
                    <div class="spotlight-portrait-card">
                        <img
                            id="spotlightPortraitImg"
                            src="{{ $activePortraitUrl ?? '' }}"
                            alt="{{ $activeSpeakerName }}"
                            class="spotlight-portrait-img {{ $activePortraitUrl ? '' : 'is-hidden' }}"
                        />
                        <div id="spotlightPortraitFallback" class="spotlight-portrait-fallback {{ $activePortraitUrl ? 'is-hidden' : '' }}">
                            <svg viewBox="0 0 240 300" fill="none" xmlns="http://www.w3.org/2000/svg" class="portrait-svg" aria-hidden="true">
                                <defs>
                                    <linearGradient id="mihrabBg" x1="0" y1="0" x2="0" y2="300" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#4e6138"/>
                                        <stop offset="100%" stop-color="#2c3820"/>
                                    </linearGradient>
                                    <linearGradient id="archGold" x1="0" y1="0" x2="240" y2="300" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#f8ffe9" stop-opacity="0.9"/>
                                        <stop offset="100%" stop-color="#cfe0ab" stop-opacity="0.5"/>
                                    </linearGradient>
                                </defs>
                                <rect width="240" height="300" fill="url(#mihrabBg)"/>
                                <path d="M24 300V126C24 66 120 26 120 26C120 26 216 66 216 126V300" stroke="url(#archGold)" stroke-width="3" fill="rgba(248,255,233,0.06)"/>
                                <circle cx="120" cy="118" r="42" fill="#f8ffe9" fill-opacity="0.92"/>
                                <path d="M90 100C92 84 104 75 120 75C136 75 148 84 150 100H90Z" fill="#54643f"/>
                                <path d="M46 300C46 232 78 186 120 186C162 186 194 232 194 300H46Z" fill="#f8ffe9" fill-opacity="0.92"/>
                                <path d="M102 186L120 218L138 186" fill="#54643f"/>
                                <circle cx="120" cy="48" r="4" fill="#d8e9b5"/>
                            </svg>
                            <span class="portrait-placeholder-tag">Slot Foto {{ $effective === 'jumat' ? 'Khatib' : 'Pemateri' }}</span>
                        </div>
                    </div>

                    <!-- Speaker / Khatib Name Card -->
                    <div class="spotlight-speaker-card">
                        <span id="spotlightRoleLabel" class="spotlight-role-label">{{ $activeRoleLabel }}</span>
                        <p id="spotlightSpeakerName" class="spotlight-speaker-name">{{ $activeSpeakerName }}</p>
                    </div>

                    <!-- Bottom-Left Live Next Prayer Countdown -->
                    <div class="spotlight-countdown-card">
                        <span class="spotlight-countdown-kicker">MENUJU</span>
                        <div id="spotlightPrayerName" class="spotlight-countdown-name">-</div>
                        <div id="spotlightCountdown" class="spotlight-countdown-timer">00:00:00</div>
                    </div>
                </div>
            </div>

            <!-- Right Main Area -->
            <div class="tv-main-content">
                <!-- Top Marquee / Header -->
                <div class="tv-header-bar">
                    <div class="marquee-container">
                        <h1 id="runningTextDisplay" class="marquee-text">{{ $runningText }}</h1>
                    </div>
                </div>

                <!-- Carousel / Slideshow / Spotlight Stage -->
                <div class="carousel-slide-container">
                    @php
                        $slideRendered = 0;
                    @endphp

                    @if($isSpotlightMode)
                        @php
                            $slideRendered++;
                            $spBg = $activeSp['bg_image_url'] ?? asset('images/tv/browse-1.jpg');
                            $spPoster = $effective === 'kajian' ? ($kajianSp['poster_image_url'] ?? null) : null;
                        @endphp
                        <div class="fade-slide active spotlight-slide" style="background-image: url('{{ $spBg }}');">
                            <div class="spotlight-scrim"></div>
                            <div class="spotlight-stage">
                                <!-- Top meta bar -->
                                <div class="spotlight-topbar">
                                    <span class="spotlight-mode-pill">
                                        {{ $effective === 'jumat' ? 'KHUTBAH & SHALAT JUMAT' : 'KAJIAN & PENGAJIAN MASJID' }}
                                    </span>
                                    <div class="spotlight-contact-pills">
                                        @if(!empty($contactBadge['phone']))
                                            <span class="contact-pill">☎ {{ $contactBadge['phone'] }}</span>
                                        @endif
                                        @if(!empty($mosque->name))
                                            <span class="contact-pill">🕌 {{ $mosque->name }}</span>
                                        @endif
                                    </div>
                                </div>

                                <!-- Main headline + optional kitab/poster slot -->
                                <div class="spotlight-hero-body">
                                    @if($effective === 'kajian' && $spPoster)
                                        <div class="spotlight-poster-frame">
                                            <img src="{{ $spPoster }}" alt="Poster / Kitab Kajian" class="spotlight-poster-img" />
                                        </div>
                                    @endif

                                    <div class="spotlight-copy">
                                        <h2 class="spotlight-title">{{ $activeSp['title'] ?? ($effective === 'jumat' ? 'Khutbah Jumat' : 'Kajian Rutin') }}</h2>

                                        @if($effective === 'kajian' && !empty($kajianSp['subtitle']))
                                            <p class="spotlight-subtitle">{{ $kajianSp['subtitle'] }}</p>
                                        @endif

                                        @if($effective === 'kajian')
                                            <div class="spotlight-meta-bar">
                                                <span class="spotlight-meta-item">🗓 {{ $kajianSp['schedule_text'] ?? 'Segera diumumkan' }}</span>
                                            </div>
                                        @else
                                            <div class="spotlight-jumat-officers">
                                                <div class="officer-chip">
                                                    <span class="officer-chip-role">Khatib</span>
                                                    <span class="officer-chip-name">{{ $jumatSp['khatib_name'] ?? '-' }}</span>
                                                </div>
                                                <div class="officer-chip">
                                                    <span class="officer-chip-role">Imam</span>
                                                    <span class="officer-chip-name">{{ $jumatSp['imam_name'] ?? '-' }}</span>
                                                </div>
                                                <div class="officer-chip">
                                                    <span class="officer-chip-role">Muadzin</span>
                                                    <span class="officer-chip-name">{{ $jumatSp['muadzin_name'] ?? '-' }}</span>
                                                </div>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if(!$isSpotlightMode)
                        @foreach($media as $index => $item)
                            @php
                                $url = is_object($item) ? $item->url : $item['url'];
                                $isPng = str_contains(strtolower($url), '.png');
                                $activeClass = $slideRendered === 0 ? 'active' : '';
                                $slideRendered++;
                            @endphp
                            <div class="fade-slide {{ $activeClass }} {{ $isPng ? 'png-slide' : '' }}" data-slide-kind="media">
                                <img src="{{ $url }}" class="hero-media-img" alt="Slide {{ $index + 1 }}">
                            </div>
                        @endforeach

                        @if(isset($events) && $events->isNotEmpty())
                            @php
                                $activeClass = $slideRendered === 0 ? 'active' : '';
                                $slideRendered++;
                            @endphp
                            <div class="fade-slide info-slide {{ $activeClass }}" data-slide-kind="info">
                                <div class="info-slide-content">
                                    <div class="slide-kicker">AGENDA MASJID</div>
                                    <h2>Kajian & Acara Terdekat</h2>
                                    <div class="agenda-list">
                                        @foreach($events->take(4) as $ev)
                                            @php
                                                $evDate = \Carbon\Carbon::parse($ev->start_at)->locale('id');
                                            @endphp
                                            <div class="agenda-card">
                                                <div class="agenda-date-box">
                                                    <span class="agenda-day">{{ $evDate->format('d') }}</span>
                                                    <span class="agenda-month">{{ $evDate->translatedFormat('M') }}</span>
                                                </div>
                                                <div class="agenda-body">
                                                    <div class="agenda-title">{{ $ev->title }}</div>
                                                    <div class="agenda-meta">
                                                        <span>🕒 {{ $evDate->translatedFormat('l, H:i') }} WIB</span>
                                                        @if($ev->location)
                                                            <span>• 📍 {{ $ev->location }}</span>
                                                        @endif
                                                        @if(!empty($ev->pic_name))
                                                            <span>• 👤 {{ $ev->pic_name }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($hasFinanceData)
                            @php
                                $activeClass = $slideRendered === 0 ? 'active' : '';
                                $slideRendered++;
                                $finBalance = $financeSummary['balance'] ?? ($financeSummary['net'] ?? 0);
                                $finIncome = $financeSummary['income'] ?? 0;
                                $finExpense = $financeSummary['expense'] ?? 0;
                                $finNet = $financeSummary['net'] ?? ($finIncome - $finExpense);
                                $finIncCount = $financeSummary['income_tx_count'] ?? 0;
                                $finExpCount = $financeSummary['expense_tx_count'] ?? 0;
                                $incPct = $financeSummary['income_ratio_pct'] ?? 50;
                                $expPct = $financeSummary['expense_ratio_pct'] ?? 50;
                                $weeklyBars = $financeSummary['weekly_bars'] ?? [];
                                $expCats = $financeSummary['expense_categories'] ?? [];
                                $incCats = $financeSummary['income_categories'] ?? [];
                                $expCatLabel = $financeSummary['expense_period_label'] ?? '30 Hari';
                                $incCatLabel = $financeSummary['income_period_label'] ?? '30 Hari';
                                $accBalances = $financeSummary['account_balances'] ?? [];
                                $recentExp = $financeSummary['recent_expenses'] ?? [];
                                $donBank = $financeSummary['donation']['bank_name'] ?? null;
                                $donAcc = $financeSummary['donation']['account_number'] ?? null;
                                $donHolder = $financeSummary['donation']['account_holder'] ?? null;
                            @endphp
                            <!-- Slide Keuangan 1: Ringkasan & Rincian per Kategori (Full Width) -->
                            <div class="fade-slide info-slide finance-slide {{ $activeClass }}" data-slide-kind="info">
                                <div class="finance-board">
                                    <div class="finance-header-row">
                                        <div class="finance-header">
                                            <span class="slide-kicker">LAPORAN TRANSPARANSI KAS</span>
                                            <h2>Ringkasan Kas 30 Hari</h2>
                                        </div>
                                        <div class="finance-countdown-pill">
                                            <span class="fc-kicker">MENUJU <span class="js-fin-prayer">-</span></span>
                                            <strong class="js-fin-timer">00:00:00</strong>
                                        </div>
                                    </div>

                                    <!-- Top 3-KPI Row -->
                                    <div class="finance-top-kpis">
                                        <div class="finance-hero-card">
                                            <div>
                                                <span class="finance-hero-label">SALDO KAS MASJID SAAT INI</span>
                                                <div class="finance-hero-value">Rp {{ number_format($finBalance, 0, ',', '.') }}</div>
                                            </div>
                                            <div class="finance-net-pill {{ $finNet >= 0 ? 'is-positive' : 'is-negative' }}">
                                                <span>Surplus 30 Hari</span>
                                                <strong>{{ $finNet >= 0 ? '+' : '-' }}Rp {{ number_format(abs($finNet), 0, ',', '.') }}</strong>
                                            </div>
                                        </div>

                                        <div class="finance-kpi-card kpi-income">
                                            <div class="kpi-label">▲ PEMASUKAN 30 HARI</div>
                                            <div class="kpi-value">Rp {{ number_format($finIncome, 0, ',', '.') }}</div>
                                            <div class="kpi-sub">{{ $finIncCount }} transaksi masuk</div>
                                        </div>

                                        <div class="finance-kpi-card kpi-expense">
                                            <div class="kpi-label">▼ PENGELUARAN 30 HARI</div>
                                            <div class="kpi-value">Rp {{ number_format($finExpense, 0, ',', '.') }}</div>
                                            <div class="kpi-sub">{{ $finExpCount }} transaksi keluar</div>
                                        </div>
                                    </div>

                                    <!-- Bottom 3-Column Detailed Analytics Grid -->
                                    <div class="finance-detail-grid">
                                        <!-- Col 1: Pengeluaran per Kategori -->
                                        <div class="finance-widget">
                                            <div class="widget-head">
                                                <div class="widget-title is-exp">▼ Pengeluaran per Kategori</div>
                                                <span class="widget-badge">{{ $expCatLabel }}</span>
                                            </div>
                                            @if(count($expCats))
                                                <div class="cat-bar-list">
                                                    @foreach(array_slice($expCats, 0, 4) as $cat)
                                                        <div class="cat-bar-item">
                                                            <div class="cat-bar-top">
                                                                <span class="cat-name">{{ $cat['name'] }}</span>
                                                                <span class="cat-right">
                                                                    <em class="cat-pct is-exp">{{ $cat['pct'] }}%</em>
                                                                    <strong>Rp {{ number_format($cat['total'], 0, ',', '.') }}</strong>
                                                                </span>
                                                            </div>
                                                            <div class="cat-track">
                                                                <div class="cat-fill is-exp" style="width: {{ max(4, (int) $cat['pct']) }}%;"></div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="weekly-empty">Belum ada rincian pengeluaran</div>
                                            @endif
                                        </div>

                                        <!-- Col 2: Pemasukan per Kategori -->
                                        <div class="finance-widget">
                                            <div class="widget-head">
                                                <div class="widget-title is-inc">▲ Pemasukan per Kategori</div>
                                                <span class="widget-badge">{{ $incCatLabel }}</span>
                                            </div>
                                            @if(count($incCats))
                                                <div class="cat-bar-list">
                                                    @foreach(array_slice($incCats, 0, 4) as $cat)
                                                        <div class="cat-bar-item">
                                                            <div class="cat-bar-top">
                                                                <span class="cat-name">{{ $cat['name'] }}</span>
                                                                <span class="cat-right">
                                                                    <em class="cat-pct is-inc">{{ $cat['pct'] }}%</em>
                                                                    <strong>Rp {{ number_format($cat['total'], 0, ',', '.') }}</strong>
                                                                </span>
                                                            </div>
                                                            <div class="cat-track">
                                                                <div class="cat-fill is-inc" style="width: {{ max(4, (int) $cat['pct']) }}%;"></div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div class="weekly-empty">Belum ada rincian pemasukan</div>
                                            @endif
                                            @if($donBank && $donAcc)
                                                <div class="donation-chip">
                                                    <span>INFAQ:</span> <strong>{{ $donBank }} • {{ $donAcc }}</strong>
                                                </div>
                                            @endif
                                        </div>

                                        <!-- Col 3: Tren 4 Minggu & Proporsi Kas -->
                                        <div class="finance-widget">
                                            <div class="widget-title">Tren &amp; Proporsi Kas</div>
                                            <div class="ratio-bar">
                                                <div class="ratio-seg ratio-inc" style="width: {{ $incPct }}%;"></div>
                                                <div class="ratio-seg ratio-exp" style="width: {{ $expPct }}%;"></div>
                                            </div>
                                            <div class="ratio-legend">
                                                <span class="legend-inc">● Masuk {{ $incPct }}%</span>
                                                <span class="legend-exp">● Keluar {{ $expPct }}%</span>
                                            </div>
                                            <div class="weekly-chart">
                                                @forelse($weeklyBars as $bar)
                                                    <div class="weekly-col">
                                                        <div class="weekly-bars-pair">
                                                            <div class="wbar wbar-inc" style="height: {{ max(6, (int) ($bar['income_pct'] ?? 0)) }}%;"></div>
                                                            <div class="wbar wbar-exp" style="height: {{ max(6, (int) ($bar['expense_pct'] ?? 0)) }}%;"></div>
                                                        </div>
                                                        <span class="weekly-label">{{ $bar['label'] ?? '' }}</span>
                                                    </div>
                                                @empty
                                                    <div class="weekly-empty">Menunggu data mingguan</div>
                                                @endforelse
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if($effective === 'laporan')
                                <!-- Slide Keuangan 2: Rincian Pengeluaran Terbaru & Posisi Saldo Akun -->
                                <div class="fade-slide info-slide finance-slide" data-slide-kind="info">
                                    <div class="finance-board">
                                        <div class="finance-header-row">
                                            <div class="finance-header">
                                                <span class="slide-kicker">AUDIT &amp; POSISI REKENING</span>
                                                <h2>Rincian Pengeluaran &amp; Posisi Kas</h2>
                                            </div>
                                            <div class="finance-countdown-pill">
                                                <span class="fc-kicker">MENUJU <span class="js-fin-prayer">-</span></span>
                                                <strong class="js-fin-timer">00:00:00</strong>
                                            </div>
                                        </div>

                                        <div class="finance-deep-grid">
                                            <!-- Left: Recent Approved Expenses -->
                                            <div class="finance-widget">
                                                <div class="widget-title is-exp">▼ Pengeluaran Terakhir yang Disetujui</div>
                                                @if(count($recentExp))
                                                    <div class="recent-exp-list">
                                                        @foreach(array_slice($recentExp, 0, 4) as $re)
                                                            <div class="recent-exp-row">
                                                                <div class="recent-exp-date">{{ $re['date_label'] }}</div>
                                                                <div class="recent-exp-info">
                                                                    <div class="recent-exp-title">{{ $re['title'] }}</div>
                                                                    <span class="recent-exp-cat">{{ $re['category'] }}</span>
                                                                </div>
                                                                <div class="recent-exp-amt">-Rp {{ number_format($re['amount'], 0, ',', '.') }}</div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <div class="weekly-empty">Belum ada pengeluaran yang disetujui</div>
                                                @endif
                                            </div>

                                            <!-- Right: Account Balances & Official Donation Box -->
                                            <div class="finance-side-stack">
                                                <div class="finance-widget">
                                                    <div class="widget-title">Posisi Saldo per Akun Kas</div>
                                                    @if(count($accBalances))
                                                        <div class="acc-list">
                                                            @foreach(array_slice($accBalances, 0, 4) as $acc)
                                                                <div class="acc-row">
                                                                    <div>
                                                                        <div class="acc-name">{{ $acc['name'] }}</div>
                                                                        <span class="acc-type">{{ strtolower($acc['type']) === 'bank' ? 'Rekening Bank' : 'Kas Tunai' }}</span>
                                                                    </div>
                                                                    <strong class="acc-bal">Rp {{ number_format($acc['balance'], 0, ',', '.') }}</strong>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <div class="acc-row">
                                                            <div>
                                                                <div class="acc-name">Total Saldo Kas Gabungan</div>
                                                                <span class="acc-type">Akun Masjid</span>
                                                            </div>
                                                            <strong class="acc-bal">Rp {{ number_format($finBalance, 0, ',', '.') }}</strong>
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="finance-infaq-box">
                                                    <span class="infaq-kicker">REKENING INFAQ &amp; SEDEKAH RESMI</span>
                                                    @if($donBank && $donAcc)
                                                        <div class="infaq-bank">{{ $donBank }}</div>
                                                        <div class="infaq-acc">{{ $donAcc }}</div>
                                                        <div class="infaq-holder">a.n. {{ $donHolder ?: ($mosque->name ?? 'DKM Masjid') }}</div>
                                                    @else
                                                        <div class="infaq-bank">{{ $mosque->name ?? 'Masjid Utama' }}</div>
                                                        <div class="infaq-holder">Salurkan infaq terbaik melalui kotak amal atau pengurus resmi DKM.</div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endif

                        @if(isset($officers) && $officers->isNotEmpty())
                            @php
                                $activeClass = $slideRendered === 0 ? 'active' : '';
                                $slideRendered++;
                            @endphp
                            <div class="fade-slide info-slide {{ $activeClass }}" data-slide-kind="info">
                                <div class="info-slide-content">
                                    <div class="slide-kicker">JADWAL IMAM &amp; MUADZIN</div>
                                    <h2>Petugas Shalat Hari Ini</h2>
                                    <div class="officers-grid">
                                        @foreach($officers->take(5) as $off)
                                            @php
                                                $prayerName = $off->prayer_name ?? $off->title ?? 'Shalat';
                                                if ($isFridayActive && strtolower($prayerName) === 'dzuhur') {
                                                    $prayerName = 'Jumat';
                                                }
                                                $imam = $off->imam_name ?? $off->person_name ?? '-';
                                                $muadzin = $off->muadzin_name ?? null;
                                                $khatib = $off->khatib_name ?? null;
                                            @endphp
                                            <div class="officer-row-card">
                                                <div class="officer-prayer-badge">{{ ucfirst($prayerName) }}</div>
                                                <div class="officer-cols">
                                                    <div>
                                                        <span class="officer-col-label">Imam</span>
                                                        <strong class="officer-col-val">{{ $imam }}</strong>
                                                    </div>
                                                    @if($muadzin)
                                                        <div>
                                                            <span class="officer-col-label">Muadzin</span>
                                                            <strong class="officer-col-val">{{ $muadzin }}</strong>
                                                        </div>
                                                    @endif
                                                    @if($khatib)
                                                        <div>
                                                            <span class="officer-col-label">Khatib</span>
                                                            <strong class="officer-col-val">{{ $khatib }}</strong>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endif

                    <!-- Floating Countdown Card on Right (Hidden via CSS in kajian/jumat spotlight modes) -->
                    <div class="floating-card">
                        <div class="floating-kicker">MENUJU</div>
                        <div id="prayerName">-</div>
                        <div id="countdown">00:00:00</div>
                    </div>
                </div>

                <!-- Bottom Metadata Bar (3 Cards) -->
                <div class="tv-bottom-bar">
                    <div class="card card-bottom" style="flex: 1;">
                        <div class="card-body">
                            <p id="mosqueNameDisplay" class="mosque-title">{{ $mosque->name ?? 'Masjid Utama' }}</p>
                            <p id="mosqueAddressDisplay" class="mosque-subtitle">{{ $mosque->address ?? (isset($prayerTimes['city']) ? ucwords(strtolower($prayerTimes['city'])) : 'Kota Jakarta') }}</p>
                        </div>
                    </div>

                    <div class="card card-bottom" style="flex: 1.25;">
                        <div class="card-body">
                            <div id="gregorianDate" class="date-text-greg">-</div>
                            <div id="hijriDate" class="date-text-hijri">-</div>
                        </div>
                    </div>

                    <div class="card card-bottom" style="flex: 0.95;">
                        <div class="card-body">
                            <h2 id="liveClock" class="live-clock-text">00:00:00</h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function adjustScale() {
            const canvas = document.getElementById('tvCanvas');
            const scaleX = window.innerWidth / 1920;
            const scaleY = window.innerHeight / 1080;
            const scale = Math.min(scaleX, scaleY);
            canvas.style.transform = `scale(${scale})`;
            canvas.style.left = `${(window.innerWidth - 1920 * scale) / 2}px`;
            canvas.style.top = `${(window.innerHeight - 1080 * scale) / 2}px`;
        }
        window.addEventListener('resize', adjustScale);
        window.addEventListener('load', adjustScale);
        adjustScale();

        // Smooth marquee only when running text overflows container
        function initMarquee() {
            const textEl = document.getElementById('runningTextDisplay');
            const container = textEl?.parentElement;
            if (!textEl || !container) return;
            textEl.classList.remove('is-scrolling');
            if (!textEl.dataset.originalText) {
                textEl.dataset.originalText = textEl.textContent.trim();
            }
            textEl.textContent = textEl.dataset.originalText;
            if (textEl.scrollWidth > container.clientWidth + 16) {
                textEl.textContent = textEl.dataset.originalText + '   ✦   ' + textEl.dataset.originalText;
                const duration = Math.max(18, Math.round(textEl.dataset.originalText.length * 0.22));
                textEl.style.animationDuration = duration + 's';
                textEl.classList.add('is-scrolling');
            }
        }
        window.addEventListener('load', initMarquee);
        setTimeout(initMarquee, 250);

        // Settings from server (mutable so live watcher applies changes without reload)
        let tvSettings = @json($tvSettings);
        let adzanSeconds = Number(tvSettings.adzan_seconds ?? 180);
        let iqomahMinutesMap = tvSettings.iqomah_minutes || {
            subuh: 10, dzuhur: 10, ashar: 10, maghrib: 7, isya: 10
        };
        let sholatMinutes = Number(tvSettings.sholat_minutes ?? 10);
        let slideIntervalSeconds = Math.max(5, Number({{ $slideInterval ?? 10 }}));
        let isFridayMode = {{ ($isFridayMode ?? false) ? 'true' : 'false' }};
        let jumatMinutes = Number({{ $jumatMinutes ?? 60 }});
        let soundEnabled = {{ (($tvSettings['sound_enabled'] ?? false)) ? 'true' : 'false' }};
        let prebeepSeconds = Number({{ $tvSettings['prebeep_seconds'] ?? 300 }});
        let beepVolume = Number({{ $tvSettings['beep_volume'] ?? 0.5 }});
        let lastStateHash = "{{ $stateHash ?? '' }}";
        let currentEffectiveMode = "{{ $effective }}";
        let isFetchingTvData = false;

        let audioCtx = null;
        let audioArmed = false;
        let lastPreBeepKey = null;
        let lastIqomahZeroKey = null;

        function playBeep(freq = 880, duration = 0.2) {
            if (!soundEnabled || !audioArmed) return;
            try {
                if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                if (audioCtx.state === 'suspended') audioCtx.resume();
                const osc = audioCtx.createOscillator();
                const gain = audioCtx.createGain();
                osc.type = 'sine';
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(beepVolume, audioCtx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + duration);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start();
                osc.stop(audioCtx.currentTime + duration);
            } catch (e) {
                console.warn('Audio play failed:', e);
            }
        }

        if (soundEnabled) {
            const hintEl = document.getElementById('unmuteHint');
            if (hintEl) hintEl.style.display = 'block';
            function armAudio() {
                try {
                    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                    audioCtx.resume().then(() => {
                        audioArmed = true;
                        if (hintEl) hintEl.style.display = 'none';
                    });
                } catch (e) {}
            }
            window.addEventListener('click', armAudio, { once: true });
            window.addEventListener('keydown', armAudio, { once: true });
            window.addEventListener('touchstart', armAudio, { once: true });
        }

        let prayerTimes = {
            subuh: "{{ $prayerTimes['subuh'] ?? '04:07' }}",
            syuruq: "{{ $prayerTimes['terbit'] ?? ($prayerTimes['syuruq'] ?? '05:26') }}",
            dzuhur: "{{ $prayerTimes['dzuhur'] ?? '11:46' }}",
            ashar: "{{ $prayerTimes['ashar'] ?? '15:11' }}",
            maghrib: "{{ $prayerTimes['maghrib'] ?? '18:00' }}",
            isya: "{{ $prayerTimes['isya'] ?? '19:15' }}"
        };

        const CACHE_KEY = 'tv_display_payload_cache';
        function saveCache(data) {
            try {
                localStorage.setItem(CACHE_KEY, JSON.stringify({ timestamp: Date.now(), data }));
            } catch (e) {}
        }

        function hydrateFromCache() {
            try {
                const cached = localStorage.getItem(CACHE_KEY);
                if (!cached) return false;
                const parsed = JSON.parse(cached);
                const age = Date.now() - parsed.timestamp;
                if (parsed.data && parsed.data.prayer_times) {
                    const pt = parsed.data.prayer_times;
                    prayerTimes.subuh = pt.subuh || prayerTimes.subuh;
                    prayerTimes.syuruq = pt.terbit || pt.syuruq || prayerTimes.syuruq;
                    prayerTimes.dzuhur = pt.dzuhur || prayerTimes.dzuhur;
                    prayerTimes.ashar = pt.ashar || prayerTimes.ashar;
                    prayerTimes.maghrib = pt.maghrib || prayerTimes.maghrib;
                    prayerTimes.isya = pt.isya || prayerTimes.isya;

                    document.querySelectorAll('.card-prayer').forEach(card => {
                        const key = card.getAttribute('data-prayer-key');
                        if (prayerTimes[key]) {
                            card.setAttribute('data-prayer-time', prayerTimes[key]);
                            const timeEl = card.querySelector('.prayer-time-text');
                            if (timeEl) timeEl.textContent = prayerTimes[key];
                        }
                    });
                }
                if (age > 7200000 || !navigator.onLine) {
                    document.getElementById('offlineIndicator').style.display = 'block';
                }
                return true;
            } catch (e) {}
            return false;
        }
        hydrateFromCache();

        let slideIntervalId = null;
        let currentPlaylistIndex = 0;
        function buildInterleavedPlaylist() {
            const mediaSlides = Array.from(document.querySelectorAll('.fade-slide[data-slide-kind="media"]'));
            const infoSlides = Array.from(document.querySelectorAll('.fade-slide[data-slide-kind="info"]'));
            if (mediaSlides.length > 0 && infoSlides.length > 0) {
                const playlist = [];
                for (let i = 0; i < mediaSlides.length; i++) {
                    playlist.push(mediaSlides[i]);
                    playlist.push(infoSlides[i % infoSlides.length]);
                }
                if (infoSlides.length > mediaSlides.length) {
                    for (let j = mediaSlides.length; j < infoSlides.length; j++) {
                        playlist.push(infoSlides[j]);
                    }
                }
                return playlist;
            }
            return Array.from(document.querySelectorAll('.fade-slide'));
        }

        function initSlideshow() {
            const allSlides = Array.from(document.querySelectorAll('.fade-slide'));
            const playlist = buildInterleavedPlaylist();
            if (slideIntervalId) clearInterval(slideIntervalId);
            currentPlaylistIndex = 0;

            if (playlist.length === 0) return;
            allSlides.forEach(s => s.classList.remove('active'));
            playlist[0].classList.add('active');

            if (playlist.length > 1) {
                slideIntervalId = setInterval(() => {
                    const prev = playlist[currentPlaylistIndex];
                    currentPlaylistIndex = (currentPlaylistIndex + 1) % playlist.length;
                    const next = playlist[currentPlaylistIndex];
                    if (prev !== next) {
                        prev.classList.remove('active');
                        next.classList.add('active');
                    }
                }, Math.max(5, slideIntervalSeconds) * 1000);
            }
        }
        initSlideshow();

        const urlParams = new URLSearchParams(window.location.search);
        const simulateParam = urlParams.get('simulate');
        const simulateStateParam = (urlParams.get('simulate_state') || '').toLowerCase();
        let baseSimulateDate = null;
        if (simulateParam) {
            const parts = simulateParam.split(':');
            if (parts.length >= 2) {
                baseSimulateDate = new Date();
                baseSimulateDate.setHours(parseInt(parts[0], 10), parseInt(parts[1], 10), parseInt(parts[2] || 0, 10));
            }
        }

        function getCurrentTime() {
            if (baseSimulateDate) {
                if (!window.simStartReal) window.simStartReal = Date.now();
                const elapsed = Math.floor((Date.now() - window.simStartReal) / 1000);
                return new Date(baseSimulateDate.getTime() + elapsed * 1000);
            }
            return new Date();
        }

        function updateDates() {
            const now = getCurrentTime();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('gregorianDate').textContent = now.toLocaleDateString('id-ID', options);

            try {
                const hijriOptions = { day: 'numeric', month: 'long', year: 'numeric', calendar: 'islamic-umalqura' };
                let hijriStr = new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', hijriOptions).format(now);
                hijriStr = hijriStr.replace(/\s+H$/i, '').trim();
                document.getElementById('hijriDate').textContent = hijriStr + ' H';
            } catch (e) {
                document.getElementById('hijriDate').textContent = '';
            }
        }

        function checkPrayerStateAndCountdown() {
            const now = getCurrentTime();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('liveClock').textContent = `${hours}:${minutes}:${seconds}`;

            if (hours === "00" && minutes === "05" && seconds === "00" && navigator.onLine) {
                window.location.reload();
            }

            const nowTotalSec = now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds();
            const prayersList = [
                { key: 'subuh', name: 'Subuh', time: prayerTimes.subuh },
                { key: 'dzuhur', name: (isFridayMode ? 'Jumat' : 'Dzuhur'), time: prayerTimes.dzuhur },
                { key: 'ashar', name: 'Ashar', time: prayerTimes.ashar },
                { key: 'maghrib', name: 'Maghrib', time: prayerTimes.maghrib },
                { key: 'isya', name: 'Isya', time: prayerTimes.isya },
            ];

            let activeStateFound = false;
            for (const p of prayersList) {
                const [pH, pM] = p.time.split(':').map(Number);
                const pStartSec = pH * 3600 + pM * 60;
                const iqomahMins = (iqomahMinutesMap[p.key] !== undefined ? iqomahMinutesMap[p.key] : 10);
                const isJumatDzuhur = p.key === 'dzuhur' && isFridayMode;
                const sholatSecs = isJumatDzuhur ? (jumatMinutes * 60) : (sholatMinutes * 60);

                const adzanEnd = pStartSec + adzanSeconds;
                const iqomahEnd = adzanEnd + (iqomahMins * 60);
                const sholatEnd = iqomahEnd + sholatSecs;

                if (soundEnabled && prebeepSeconds > 0 && nowTotalSec === (pStartSec - prebeepSeconds)) {
                    const beepKey = p.key + '_' + now.toDateString();
                    if (lastPreBeepKey !== beepKey) {
                        lastPreBeepKey = beepKey;
                        playBeep(880, 0.4);
                    }
                }

                if (nowTotalSec >= pStartSec && nowTotalSec < adzanEnd) {
                    showOverlay('adzan', p.name, adzanEnd - nowTotalSec);
                    activeStateFound = true;
                    break;
                } else if (nowTotalSec >= adzanEnd && nowTotalSec < iqomahEnd) {
                    const remaining = iqomahEnd - nowTotalSec;
                    showOverlay('iqomah', p.name, remaining);
                    if (soundEnabled && remaining === 1) {
                        const zeroKey = p.key + '_iqomah_' + now.toDateString();
                        if (lastIqomahZeroKey !== zeroKey) {
                            lastIqomahZeroKey = zeroKey;
                            playBeep(1200, 0.3);
                        }
                    }
                    activeStateFound = true;
                    break;
                } else if (nowTotalSec >= iqomahEnd && nowTotalSec < sholatEnd) {
                    showOverlay(isJumatDzuhur ? 'khutbah' : 'sholat', p.name, sholatEnd - nowTotalSec);
                    activeStateFound = true;
                    break;
                }
            }

            if (['adzan', 'iqomah', 'sholat', 'khutbah'].includes(simulateStateParam)) {
                const simLabel = simulateStateParam === 'khutbah' ? 'Jumat' : 'Maghrib';
                const simRemaining = simulateStateParam === 'adzan' ? 165 : (simulateStateParam === 'iqomah' ? 412 : (simulateStateParam === 'khutbah' ? 2400 : 540));
                showOverlay(simulateStateParam, simLabel, simRemaining);
                activeStateFound = true;
            }

            if (!activeStateFound) {
                document.getElementById('fullscreenOverlay').style.display = 'none';
            }

            const allPrayersWithSyuruq = [
                { key: 'subuh', name: 'Subuh', time: prayerTimes.subuh },
                { key: 'syuruq', name: 'Syuruq', time: prayerTimes.syuruq },
                { key: 'dzuhur', name: (isFridayMode ? 'Jumat' : 'Dzuhur'), time: prayerTimes.dzuhur },
                { key: 'ashar', name: 'Ashar', time: prayerTimes.ashar },
                { key: 'maghrib', name: 'Maghrib', time: prayerTimes.maghrib },
                { key: 'isya', name: 'Isya', time: prayerTimes.isya },
            ];

            let nextPrayer = null;
            let nextPrayerTimeDate = null;
            for (const p of allPrayersWithSyuruq) {
                const parts = p.time.split(':');
                const pMin = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10);
                if (pMin > (now.getHours() * 60 + now.getMinutes()) || (pMin === (now.getHours() * 60 + now.getMinutes()) && now.getSeconds() === 0)) {
                    nextPrayer = p;
                    nextPrayerTimeDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), parseInt(parts[0], 10), parseInt(parts[1], 10), 0);
                    break;
                }
            }

            if (!nextPrayer) {
                nextPrayer = allPrayersWithSyuruq[0];
                const parts = nextPrayer.time.split(':');
                nextPrayerTimeDate = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1, parseInt(parts[0], 10), parseInt(parts[1], 10), 0);
            }

            let countdownStr = '00:00:00';
            const diffMs = nextPrayerTimeDate - now;
            if (diffMs > 0) {
                const h = Math.floor(diffMs / 3600000);
                const m = Math.floor((diffMs % 3600000) / 60000);
                const s = Math.floor((diffMs % 60000) / 1000);
                countdownStr = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            }

            const pNameEl = document.getElementById('prayerName');
            const cdEl = document.getElementById('countdown');
            if (pNameEl) pNameEl.textContent = nextPrayer.name;
            if (cdEl) cdEl.textContent = countdownStr;

            // Mirror countdown into Spotlight sidebar card & Finance board header pills
            const spNameEl = document.getElementById('spotlightPrayerName');
            const spCdEl = document.getElementById('spotlightCountdown');
            if (spNameEl) spNameEl.textContent = nextPrayer.name;
            if (spCdEl) spCdEl.textContent = countdownStr;
            document.querySelectorAll('.js-fin-prayer').forEach(el => { el.textContent = nextPrayer.name; });
            document.querySelectorAll('.js-fin-timer').forEach(el => { el.textContent = countdownStr; });

            document.querySelectorAll('.card-prayer').forEach(card => {
                card.classList.remove('active-prayer');
                if (nextPrayer && card.getAttribute('data-prayer-key') === nextPrayer.key) {
                    card.classList.add('active-prayer');
                }
            });
        }

        function showOverlay(state, prayerName, remainingSecs) {
            const overlayEl = document.getElementById('fullscreenOverlay');
            const headlineEl = document.getElementById('heningHeadline');
            const pillEl = document.getElementById('overlayPill');
            const titleEl = document.getElementById('overlayTitle');
            const timerEl = document.getElementById('overlayTimer');
            const msgEl = document.getElementById('overlayMessage');
            const noticeEl = document.getElementById('overlayNotice');

            overlayEl.setAttribute('data-overlay-state', state);
            overlayEl.style.display = 'flex';
            const remMin = String(Math.floor(remainingSecs / 60)).padStart(2, '0');
            const remSec = String(remainingSecs % 60).padStart(2, '0');
            timerEl.textContent = `${remMin}:${remSec}`;

            if (state === 'adzan') {
                if (headlineEl) headlineEl.textContent = 'HARAP TENANG & TIDAK BERSUARA';
                pillEl.textContent = 'SAATNYA ADZAN';
                titleEl.textContent = `WAKTU ADZAN ${prayerName.toUpperCase()}`;
                msgEl.textContent = `Hentikan sejenak aktivitas dan dengarkan panggilan adzan dengan khusyuk.`;
                noticeEl.textContent = `Mode Hening aktif otomatis sejak Adzan hingga rangkaian Shalat selesai`;
            } else if (state === 'iqomah') {
                if (headlineEl) headlineEl.textContent = 'HARAP TENANG & TIDAK BERSUARA';
                pillEl.textContent = 'MENUJU IQOMAH';
                titleEl.textContent = `IQOMAH ${prayerName.toUpperCase()}`;
                msgEl.textContent = `Luruskan dan rapatkan shaf. Mohon tidak berbicara dan silent ponsel Anda.`;
                noticeEl.textContent = `Mode Hening aktif otomatis hingga rangkaian Shalat selesai`;
            } else if (state === 'sholat') {
                if (headlineEl) headlineEl.textContent = 'HARAP TENANG & TIDAK BERSUARA';
                pillEl.textContent = 'SHALAT BERJAMAAH';
                titleEl.textContent = `SHOLAT SEDANG BERLANGSUNG`;
                msgEl.textContent = `Mohon tidak bersuara, matikan atau silent ponsel, dan jaga kekhusyukan shaf.`;
                noticeEl.textContent = `Layar diredupkan selama Shalat berlangsung hingga selesai`;
            } else if (state === 'khutbah') {
                if (headlineEl) headlineEl.textContent = 'HARAP TENANG & TIDAK BERSUARA';
                pillEl.textContent = 'KHUTBAH JUMAT';
                titleEl.textContent = `KHUTBAH JUMAT SEDANG BERLANGSUNG`;
                msgEl.textContent = `Mohon simak khutbah dengan tenang, tidak berbicara, dan silent ponsel Anda.`;
                noticeEl.textContent = `Layar diredupkan selama Khutbah & Shalat Jumat berlangsung`;
            }
        }

        setInterval(checkPrayerStateAndCountdown, 1000);
        setInterval(updateDates, 60000);
        updateDates();
        checkPrayerStateAndCountdown();

        let currentActiveMode = "{{ $activeMode ?? 'normal' }}";

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatRp(val) {
            const num = Math.abs(Number(val || 0));
            return (Number(val || 0) < 0 ? '-' : '') + 'Rp ' + num.toLocaleString('id-ID');
        }

        function syncSpotlightSidebar(effectiveMode, spotlight) {
            if (!spotlight) return;
            const isJumat = effectiveMode === 'jumat';
            const data = isJumat ? (spotlight.jumat || {}) : (spotlight.kajian || {});
            const photoUrl = isJumat ? data.khatib_photo_url : data.speaker_photo_url;
            const roleLabel = isJumat ? 'Khatib' : (data.speaker_role || 'Pemateri');
            const speakerName = isJumat ? (data.khatib_name || '-') : (data.speaker_name || '-');

            const imgEl = document.getElementById('spotlightPortraitImg');
            const fallbackEl = document.getElementById('spotlightPortraitFallback');
            const roleEl = document.getElementById('spotlightRoleLabel');
            const nameEl = document.getElementById('spotlightSpeakerName');

            if (imgEl && fallbackEl) {
                if (photoUrl) {
                    imgEl.src = photoUrl;
                    imgEl.alt = speakerName;
                    imgEl.classList.remove('is-hidden');
                    fallbackEl.classList.add('is-hidden');
                } else {
                    imgEl.classList.add('is-hidden');
                    fallbackEl.classList.remove('is-hidden');
                }
            }
            if (roleEl) roleEl.textContent = roleLabel;
            if (nameEl) nameEl.textContent = speakerName;
            const tagEl = fallbackEl?.querySelector('.portrait-placeholder-tag');
            if (tagEl) tagEl.textContent = isJumat ? 'Slot Foto Khatib' : 'Slot Foto Pemateri';
        }

        function updateTvDisplay(data) {
            if (!data) return;
            const canvas = document.getElementById('tvCanvas');
            const effMode = data.effective_mode || data.active_mode || 'normal';
            if (canvas) {
                if (data.active_mode) canvas.setAttribute('data-active-mode', data.active_mode);
                canvas.setAttribute('data-effective-mode', effMode);
            }

            const isSpotlight = effMode === 'kajian' || effMode === 'jumat';
            if (isSpotlight && data.spotlight) {
                syncSpotlightSidebar(effMode, data.spotlight);
            }

            let slidesHtml = '';
            let slideCount = 0;

            if (isSpotlight && data.spotlight) {
                const isJumat = effMode === 'jumat';
                const sp = isJumat ? (data.spotlight.jumat || {}) : (data.spotlight.kajian || {});
                const badge = data.spotlight.contact_badge || {};
                const bgUrl = escapeHtml(sp.bg_image_url || '/images/tv/browse-1.jpg');
                const posterHtml = (!isJumat && sp.poster_image_url)
                    ? `<div class="spotlight-poster-frame"><img src="${escapeHtml(sp.poster_image_url)}" alt="Poster" class="spotlight-poster-img" /></div>`
                    : '';
                const subtitleHtml = (!isJumat && sp.subtitle)
                    ? `<p class="spotlight-subtitle">${escapeHtml(sp.subtitle)}</p>`
                    : '';
                const bottomMetaHtml = isJumat
                    ? `<div class="spotlight-jumat-officers">
                           <div class="officer-chip"><span class="officer-chip-role">Khatib</span><span class="officer-chip-name">${escapeHtml(sp.khatib_name || '-')}</span></div>
                           <div class="officer-chip"><span class="officer-chip-role">Imam</span><span class="officer-chip-name">${escapeHtml(sp.imam_name || '-')}</span></div>
                           <div class="officer-chip"><span class="officer-chip-role">Muadzin</span><span class="officer-chip-name">${escapeHtml(sp.muadzin_name || '-')}</span></div>
                       </div>`
                    : `<div class="spotlight-meta-bar"><span class="spotlight-meta-item">🗓 ${escapeHtml(sp.schedule_text || 'Segera diumumkan')}</span></div>`;

                const phonePill = badge.phone ? `<span class="contact-pill">☎ ${escapeHtml(badge.phone)}</span>` : '';
                const mosquePill = data.mosque?.name ? `<span class="contact-pill">🕌 ${escapeHtml(data.mosque.name)}</span>` : '';

                slideCount++;
                slidesHtml += `
                    <div class="fade-slide active spotlight-slide" style="background-image: url('${bgUrl}');">
                        <div class="spotlight-scrim"></div>
                        <div class="spotlight-stage">
                            <div class="spotlight-topbar">
                                <span class="spotlight-mode-pill">${isJumat ? 'KHUTBAH & SHALAT JUMAT' : 'KAJIAN & PENGAJIAN MASJID'}</span>
                                <div class="spotlight-contact-pills">${phonePill}${mosquePill}</div>
                            </div>
                            <div class="spotlight-hero-body">
                                ${posterHtml}
                                <div class="spotlight-copy">
                                    <h2 class="spotlight-title">${escapeHtml(sp.title || (isJumat ? 'Khutbah Jumat' : 'Kajian Rutin'))}</h2>
                                    ${subtitleHtml}
                                    ${bottomMetaHtml}
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            } else {
                if (data.media && data.media.length > 0) {
                    data.media.forEach((item, index) => {
                        const url = escapeHtml(typeof item === 'object' ? item.url : item);
                        const isPng = url.toLowerCase().includes('.png');
                        const activeClass = slideCount === 0 ? 'active' : '';
                        slideCount++;
                        slidesHtml += `
                            <div class="fade-slide ${activeClass} ${isPng ? 'png-slide' : ''}" data-slide-kind="media">
                                <img src="${url}" class="hero-media-img" alt="Slide ${index + 1}">
                            </div>
                        `;
                    });
                }

                if (data.events && data.events.length > 0) {
                    let eventsHtml = '';
                    data.events.slice(0, 4).forEach(ev => {
                        const d = new Date(ev.start_at);
                        const day = escapeHtml(String(d.getDate()).padStart(2, '0'));
                        const month = escapeHtml(d.toLocaleString('id-ID', { month: 'short' }));
                        const timeStr = escapeHtml(d.toLocaleString('id-ID', { weekday: 'long', hour: '2-digit', minute: '2-digit' }));
                        const locStr = ev.location ? `<span>• 📍 ${escapeHtml(ev.location)}</span>` : '';
                        const picStr = ev.pic_name ? `<span>• 👤 ${escapeHtml(ev.pic_name)}</span>` : '';
                        eventsHtml += `
                            <div class="agenda-card">
                                <div class="agenda-date-box">
                                    <span class="agenda-day">${day}</span>
                                    <span class="agenda-month">${month}</span>
                                </div>
                                <div class="agenda-body">
                                    <div class="agenda-title">${escapeHtml(ev.title)}</div>
                                    <div class="agenda-meta"><span>🕒 ${timeStr} WIB</span>${locStr}${picStr}</div>
                                </div>
                            </div>
                        `;
                    });
                    const activeClass = slideCount === 0 ? 'active' : '';
                    slideCount++;
                    slidesHtml += `
                        <div class="fade-slide info-slide ${activeClass}" data-slide-kind="info">
                            <div class="info-slide-content">
                                <div class="slide-kicker">AGENDA MASJID</div>
                                <h2>${'Kajian' + ' & Acara Terdekat'}</h2>
                                <div class="agenda-list">${eventsHtml}</div>
                            </div>
                        </div>
                    `;
                }

                if (data.finance_summary && (data.finance_summary.has_transactions || data.finance_summary.income > 0 || data.finance_summary.expense > 0)) {
                    const f = data.finance_summary;
                    const bal = f.balance !== undefined ? f.balance : f.net;
                    const netVal = Number(f.net || 0);
                    const netCls = netVal >= 0 ? 'is-positive' : 'is-negative';
                    const netStr = (netVal >= 0 ? '+' : '-') + 'Rp ' + Math.abs(netVal).toLocaleString('id-ID');
                    const incPct = Number(f.income_ratio_pct ?? 50);
                    const expPct = Number(f.expense_ratio_pct ?? 50);
                    const incCount = Number(f.income_tx_count ?? 0);
                    const expCount = Number(f.expense_tx_count ?? 0);
                    const expCatLabel = escapeHtml(f.expense_period_label || '30 Hari');
                    const incCatLabel = escapeHtml(f.income_period_label || '30 Hari');
                    const don = f.donation || {};
                    const donHtml = (don.bank_name && don.account_number)
                        ? `<div class="donation-chip"><span>INFAQ:</span> <strong>${escapeHtml(don.bank_name)} • ${escapeHtml(don.account_number)}</strong></div>`
                        : '';
                    const renderCatList = (items, tone, emptyMsg) => {
                        if (!Array.isArray(items) || !items.length) {
                            return `<div class="weekly-empty">${emptyMsg}</div>`;
                        }
                        return `<div class="cat-bar-list">` + items.slice(0, 4).map(c => `
                            <div class="cat-bar-item">
                                <div class="cat-bar-top">
                                    <span class="cat-name">${escapeHtml(c.name)}</span>
                                    <span class="cat-right">
                                        <em class="cat-pct ${tone}">${Number(c.pct || 0)}%</em>
                                        <strong>${escapeHtml(formatRp(c.total))}</strong>
                                    </span>
                                </div>
                                <div class="cat-track">
                                    <div class="cat-fill ${tone}" style="width: ${Math.max(4, Number(c.pct || 0))}%;"></div>
                                </div>
                            </div>`).join('') + `</div>`;
                    };
                    const barsHtml = (Array.isArray(f.weekly_bars) && f.weekly_bars.length)
                        ? f.weekly_bars.map(b => `
                            <div class="weekly-col">
                                <div class="weekly-bars-pair">
                                    <div class="wbar wbar-inc" style="height: ${Math.max(6, Number(b.income_pct || 0))}%;"></div>
                                    <div class="wbar wbar-exp" style="height: ${Math.max(6, Number(b.expense_pct || 0))}%;"></div>
                                </div>
                                <span class="weekly-label">${escapeHtml(b.label)}</span>
                            </div>`).join('')
                        : `<div class="weekly-empty">Menunggu data mingguan</div>`;

                    const activeClass = slideCount === 0 ? 'active' : '';
                    slideCount++;
                    slidesHtml += `
                        <div class="fade-slide info-slide finance-slide ${activeClass}" data-slide-kind="info">
                            <div class="finance-board">
                                <div class="finance-header-row">
                                    <div class="finance-header">
                                        <span class="slide-kicker">LAPORAN TRANSPARANSI KAS</span>
                                        <h2>${'Ringkasan Kas' + ' 30 Hari'}</h2>
                                    </div>
                                    <div class="finance-countdown-pill">
                                        <span class="fc-kicker">MENUJU <span class="js-fin-prayer">-</span></span>
                                        <strong class="js-fin-timer">00:00:00</strong>
                                    </div>
                                </div>
                                <div class="finance-top-kpis">
                                    <div class="finance-hero-card">
                                        <div>
                                            <span class="finance-hero-label">SALDO KAS MASJID SAAT INI</span>
                                            <div class="finance-hero-value">${escapeHtml(formatRp(bal))}</div>
                                        </div>
                                        <div class="finance-net-pill ${netCls}">
                                            <span>Surplus 30 Hari</span>
                                            <strong>${escapeHtml(netStr)}</strong>
                                        </div>
                                    </div>
                                    <div class="finance-kpi-card kpi-income">
                                        <div class="kpi-label">▲ PEMASUKAN 30 HARI</div>
                                        <div class="kpi-value">${escapeHtml(formatRp(f.income))}</div>
                                        <div class="kpi-sub">${incCount} transaksi masuk</div>
                                    </div>
                                    <div class="finance-kpi-card kpi-expense">
                                        <div class="kpi-label">▼ PENGELUARAN 30 HARI</div>
                                        <div class="kpi-value">${escapeHtml(formatRp(f.expense))}</div>
                                        <div class="kpi-sub">${expCount} transaksi keluar</div>
                                    </div>
                                </div>
                                <div class="finance-detail-grid">
                                    <div class="finance-widget">
                                        <div class="widget-head">
                                            <div class="widget-title is-exp">▼ Pengeluaran per Kategori</div>
                                            <span class="widget-badge">${expCatLabel}</span>
                                        </div>
                                        ${renderCatList(f.expense_categories, 'is-exp', 'Belum ada rincian pengeluaran')}
                                    </div>
                                    <div class="finance-widget">
                                        <div class="widget-head">
                                            <div class="widget-title is-inc">▲ Pemasukan per Kategori</div>
                                            <span class="widget-badge">${incCatLabel}</span>
                                        </div>
                                        ${renderCatList(f.income_categories, 'is-inc', 'Belum ada rincian pemasukan')}
                                        ${donHtml}
                                    </div>
                                    <div class="finance-widget">
                                        <div class="widget-title">Tren &amp; Proporsi Kas</div>
                                        <div class="ratio-bar">
                                            <div class="ratio-seg ratio-inc" style="width: ${incPct}%;"></div>
                                            <div class="ratio-seg ratio-exp" style="width: ${expPct}%;"></div>
                                        </div>
                                        <div class="ratio-legend">
                                            <span class="legend-inc">● Masuk ${incPct}%</span>
                                            <span class="legend-exp">● Keluar ${expPct}%</span>
                                        </div>
                                        <div class="weekly-chart">${barsHtml}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;

                    if (effMode === 'laporan') {
                        const recentExp = Array.isArray(f.recent_expenses) ? f.recent_expenses : [];
                        const accList = Array.isArray(f.account_balances) ? f.account_balances : [];
                        const recHtml = recentExp.length
                            ? `<div class="recent-exp-list">` + recentExp.slice(0, 4).map(re => `
                                <div class="recent-exp-row">
                                    <div class="recent-exp-date">${escapeHtml(re.date_label)}</div>
                                    <div class="recent-exp-info">
                                        <div class="recent-exp-title">${escapeHtml(re.title)}</div>
                                        <span class="recent-exp-cat">${escapeHtml(re.category)}</span>
                                    </div>
                                    <div class="recent-exp-amt">-${escapeHtml(formatRp(re.amount))}</div>
                                </div>`).join('') + `</div>`
                            : `<div class="weekly-empty">Belum ada pengeluaran yang disetujui</div>`;
                        const accHtml = accList.length
                            ? `<div class="acc-list">` + accList.slice(0, 4).map(a => `
                                <div class="acc-row">
                                    <div>
                                        <div class="acc-name">${escapeHtml(a.name)}</div>
                                        <span class="acc-type">${String(a.type).toLowerCase() === 'bank' ? 'Rekening Bank' : 'Kas Tunai'}</span>
                                    </div>
                                    <strong class="acc-bal">${escapeHtml(formatRp(a.balance))}</strong>
                                </div>`).join('') + `</div>`
                            : `<div class="acc-row"><div><div class="acc-name">Total Saldo Kas Gabungan</div><span class="acc-type">Akun Masjid</span></div><strong class="acc-bal">${escapeHtml(formatRp(bal))}</strong></div>`;
                        const infaqBoxHtml = (don.bank_name && don.account_number)
                            ? `<div class="infaq-bank">${escapeHtml(don.bank_name)}</div><div class="infaq-acc">${escapeHtml(don.account_number)}</div><div class="infaq-holder">a.n. ${escapeHtml(don.account_holder || data.mosque?.name || 'DKM Masjid')}</div>`
                            : `<div class="infaq-bank">${escapeHtml(data.mosque?.name || 'Masjid Utama')}</div><div class="infaq-holder">Salurkan infaq terbaik melalui kotak amal atau pengurus resmi DKM.</div>`;

                        slideCount++;
                        slidesHtml += `
                            <div class="fade-slide info-slide finance-slide" data-slide-kind="info">
                                <div class="finance-board">
                                    <div class="finance-header-row">
                                        <div class="finance-header">
                                            <span class="slide-kicker">AUDIT &amp; POSISI REKENING</span>
                                            <h2>Rincian Pengeluaran &amp; Posisi Kas</h2>
                                        </div>
                                        <div class="finance-countdown-pill">
                                            <span class="fc-kicker">MENUJU <span class="js-fin-prayer">-</span></span>
                                            <strong class="js-fin-timer">00:00:00</strong>
                                        </div>
                                    </div>
                                    <div class="finance-deep-grid">
                                        <div class="finance-widget">
                                            <div class="widget-title is-exp">▼ Pengeluaran Terakhir yang Disetujui</div>
                                            ${recHtml}
                                        </div>
                                        <div class="finance-side-stack">
                                            <div class="finance-widget">
                                                <div class="widget-title">Posisi Saldo per Akun Kas</div>
                                                ${accHtml}
                                            </div>
                                            <div class="finance-infaq-box">
                                                <span class="infaq-kicker">REKENING INFAQ &amp; SEDEKAH RESMI</span>
                                                ${infaqBoxHtml}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    }
                }

                if (data.officers && data.officers.length > 0) {
                    let officerRows = '';
                    data.officers.slice(0, 5).forEach(off => {
                        let prayerName = off.prayer_name || off.title || 'Shalat';
                        if (data.is_friday_mode && prayerName.toLowerCase() === 'dzuhur') prayerName = 'Jumat';
                        const prayerLabel = escapeHtml(prayerName.charAt(0).toUpperCase() + prayerName.slice(1));
                        const imam = escapeHtml(off.imam_name || off.person_name || '-');
                        const muadzinHtml = off.muadzin_name ? `<div><span class="officer-col-label">Muadzin</span><strong class="officer-col-val">${escapeHtml(off.muadzin_name)}</strong></div>` : '';
                        const khatibHtml = off.khatib_name ? `<div><span class="officer-col-label">Khatib</span><strong class="officer-col-val">${escapeHtml(off.khatib_name)}</strong></div>` : '';
                        officerRows += `
                            <div class="officer-row-card">
                                <div class="officer-prayer-badge">${prayerLabel}</div>
                                <div class="officer-cols">
                                    <div><span class="officer-col-label">Imam</span><strong class="officer-col-val">${imam}</strong></div>
                                    ${muadzinHtml}
                                    ${khatibHtml}
                                </div>
                            </div>
                        `;
                    });
                    const activeClass = slideCount === 0 ? 'active' : '';
                    slideCount++;
                    slidesHtml += `
                        <div class="fade-slide info-slide ${activeClass}" data-slide-kind="info">
                            <div class="info-slide-content">
                                <div class="slide-kicker">JADWAL IMAM &amp; MUADZIN</div>
                                <h2>${'Petugas Shalat' + ' Hari Ini'}</h2>
                                <div class="officers-grid">${officerRows}</div>
                            </div>
                        </div>
                    `;
                }
            }

            const prevPrayerName = document.getElementById('prayerName')?.textContent || '-';
            const prevCountdown = document.getElementById('countdown')?.textContent || '00:00:00';

            slidesHtml += `
                <div class="floating-card">
                    <div class="floating-kicker">MENUJU</div>
                    <div id="prayerName">${escapeHtml(prevPrayerName)}</div>
                    <div id="countdown">${escapeHtml(prevCountdown)}</div>
                </div>
            `;

            const container = document.querySelector('.carousel-slide-container');
            if (container) {
                container.innerHTML = slidesHtml;
                initSlideshow();
            }
        }

        function syncSidebarCardsInPlace() {
            document.querySelectorAll('.card-prayer').forEach(card => {
                const key = card.getAttribute('data-prayer-key');
                if (prayerTimes[key]) {
                    card.setAttribute('data-prayer-time', prayerTimes[key]);
                    const timeEl = card.querySelector('.prayer-time-text');
                    if (timeEl) timeEl.textContent = prayerTimes[key];
                }
                if (key === 'dzuhur') {
                    const nameEl = card.querySelector('.prayer');
                    if (nameEl) nameEl.textContent = isFridayMode ? 'Jumat' : 'Dzuhur';
                }
                const badgeEl = card.querySelector('.iqomah-badge');
                if (badgeEl && key !== 'syuruq') {
                    badgeEl.textContent = (key === 'dzuhur' && isFridayMode)
                        ? 'Khutbah'
                        : '+' + Number(iqomahMinutesMap[key] ?? 10) + 'm';
                }
            });
        }

        function fetchTvData() {
            if (isFetchingTvData) return;
            isFetchingTvData = true;

            const currentParams = new URLSearchParams(window.location.search);
            const mosqueQuery = currentParams.get('mosque') ? `mosque=${encodeURIComponent(currentParams.get('mosque'))}` : '';
            const modeParam = currentParams.get('preview')
                ? `preview=${encodeURIComponent(currentParams.get('preview'))}`
                : (currentParams.get('mode') ? `mode=${encodeURIComponent(currentParams.get('mode'))}` : '');
            const queryParts = [mosqueQuery, modeParam].filter(Boolean);
            const queryString = queryParts.length ? '?' + queryParts.join('&') : '';

            fetch(`/jadwal-shalat/data${queryString}`, { cache: 'no-store' })
                .then(res => {
                    if (!res.ok) throw new Error('Network response was not ok');
                    return res.json();
                })
                .then(data => {
                    if (!data || !data.prayer_times) return;

                    const pt = data.prayer_times;
                    prayerTimes.subuh = pt.subuh || prayerTimes.subuh;
                    prayerTimes.syuruq = pt.terbit || pt.syuruq || prayerTimes.syuruq;
                    prayerTimes.dzuhur = pt.dzuhur || prayerTimes.dzuhur;
                    prayerTimes.ashar = pt.ashar || prayerTimes.ashar;
                    prayerTimes.maghrib = pt.maghrib || prayerTimes.maghrib;
                    prayerTimes.isya = pt.isya || prayerTimes.isya;

                    document.getElementById('offlineIndicator').style.display = 'none';

                    const changed = !data.state_hash || data.state_hash !== lastStateHash;
                    if (!changed) {
                        return;
                    }

                    lastStateHash = data.state_hash || '';

                    if (data.tv_settings) {
                        tvSettings = data.tv_settings;
                        adzanSeconds = Number(tvSettings.adzan_seconds ?? 180);
                        iqomahMinutesMap = tvSettings.iqomah_minutes || iqomahMinutesMap;
                        sholatMinutes = Number(tvSettings.sholat_minutes ?? 10);
                        slideIntervalSeconds = Math.max(5, Number(tvSettings.slide_interval_seconds ?? 10));
                        jumatMinutes = Number(data.jumat_minutes ?? tvSettings.jumat_minutes ?? 60);
                        soundEnabled = !!tvSettings.sound_enabled;
                        prebeepSeconds = Number(tvSettings.prebeep_seconds ?? 300);
                        beepVolume = Number(tvSettings.beep_volume ?? 0.5);
                    }
                    isFridayMode = !!data.is_friday_mode;

                    if (typeof data.running_text === 'string') {
                        const textEl = document.getElementById('runningTextDisplay');
                        if (textEl && textEl.dataset.originalText !== data.running_text.trim()) {
                            textEl.dataset.originalText = data.running_text.trim();
                            textEl.textContent = data.running_text.trim();
                            initMarquee();
                        }
                    }

                    if (data.mosque) {
                        const mName = document.getElementById('mosqueNameDisplay');
                        const mAddr = document.getElementById('mosqueAddressDisplay');
                        if (mName && data.mosque.name) mName.textContent = data.mosque.name;
                        if (mAddr) {
                            mAddr.textContent = data.mosque.address || (pt.city ? String(pt.city) : 'Kota Jakarta');
                        }
                    }

                    syncSidebarCardsInPlace();

                    const nextEffMode = data.effective_mode || data.active_mode || 'normal';
                    const applyDomUpdate = () => {
                        currentActiveMode = data.active_mode || currentActiveMode;
                        currentEffectiveMode = nextEffMode;
                        updateTvDisplay(data);
                        checkPrayerStateAndCountdown();
                    };

                    if (nextEffMode !== currentEffectiveMode) {
                        const canvas = document.getElementById('tvCanvas');
                        if (canvas) {
                            canvas.style.transition = 'opacity 0.28s ease';
                            canvas.style.opacity = '0';
                            setTimeout(() => {
                                applyDomUpdate();
                                canvas.style.opacity = '1';
                            }, 280);
                        } else {
                            applyDomUpdate();
                        }
                    } else {
                        applyDomUpdate();
                    }

                    saveCache(data);
                })
                .catch(err => {
                    console.warn('Failed fetching tv data, running on cache:', err);
                    document.getElementById('offlineIndicator').style.display = 'block';
                })
                .finally(() => {
                    isFetchingTvData = false;
                });
        }

        // Fast 3-second live watcher (no page refresh required)
        setInterval(fetchTvData, 3000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) fetchTvData();
        });
        fetchTvData();
    </script>
</body>
</html>
