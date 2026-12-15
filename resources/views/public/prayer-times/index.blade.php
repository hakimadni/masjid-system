<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Shalat - {{ $mosque->name ?? 'Masjid' }}</title>
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" rel="stylesheet" />
    <link href="{{ asset('css/tv.css') }}?v={{ filemtime(public_path('css/tv.css')) }}" rel="stylesheet" type="text/css" />
    <script src="https://code.jquery.com/jquery-3.6.1.min.js"></script>
</head>
<body>

    <div id="tvCanvas">
        <!-- Offline Indicator -->
        <div id="offlineIndicator">● Mode Luring</div>

        <!-- Mode Indicator Banner / Notice for Display Modes -->
        <div id="modeIndicatorNotice" data-display-mode="{{ $displayMode ?? 'normal' }}" style="position: absolute; top: 15px; left: 50%; transform: translateX(-50%); z-index: 1080; background: rgba(89,104,67,0.95); color: #f8ffe9; padding: 8px 24px; border-radius: 20px; font-size: 16px; font-weight: 600; box-shadow: 0 4px 15px rgba(0,0,0,0.25);">
            @if(($displayMode ?? 'normal') === 'jumat')
                Mode Jumat: Waktu Dzuhur digantikan Jadwal Jumat.
            @elseif(($displayMode ?? 'normal') === 'kajian')
                Mode Kajian: Menampilkan Jadwal Shalat & Kajian/Kegiatan Masjid.
            @elseif(($displayMode ?? 'normal') === 'laporan')
                Mode Laporan: Menampilkan Ringkasan Keuangan Masjid 30 Hari Terakhir.
            @elseif(($displayMode ?? 'normal') === 'media')
                Mode Media: Menampilkan Media dan Pengajian Masjid.
            @else
                Jadwal Sholat Hari Ini
            @endif
        </div>

        <!-- Fullscreen Adzan / Iqomah / Sholat Overlay -->
        <div id="fullscreenOverlay">
            <div id="overlayContent" style="text-align: center; padding: 40px; max-width: 1200px;">
                <h1 id="overlayTitle" style="font-size: 64px; font-weight: 700; margin-bottom: 24px; color: #f8ffe9; font-family: 'Poppins', sans-serif;">WAKTU ADZAN SUBUH</h1>
                <div id="overlayTimer" style="font-size: 110px; font-family: monospace; font-weight: 800; letter-spacing: 2px; margin: 30px 0; color: #f8ffe9;">03:00</div>
                <p id="overlayMessage" style="font-size: 28px; margin-top: 20px; color: #d1dcbc; font-family: 'Poppins', sans-serif;">Silakan bersiap untuk menunaikan shalat berjamaah.</p>
            </div>
        </div>

        <div class="tv-wrapper">
            @php
                $isFridayActive = ($displayMode === 'jumat') || ($isFridayMode ?? false);
                $todayTimes = $todayPrayerTimes ?? [];
                $prayers = [
                    ['key' => 'subuh', 'name' => 'Subuh', 'time' => $todayTimes['subuh'] ?? '04:07', 'svg' => '<img src="/images/tv/Fajr.png" class="prayer-icon" alt="" />'],
                    ['key' => 'syuruq', 'name' => 'Syuruq', 'time' => $todayTimes['terbit'] ?? ($todayTimes['syuruq'] ?? '05:26'), 'svg' => '<img src="/images/tv/Shurq.png" class="prayer-icon" alt="" />'],
                    ['key' => 'dzuhur', 'name' => ($isFridayActive ? 'Jumat' : 'Dzuhur'), 'time' => $todayTimes['dzuhur'] ?? '11:46', 'svg' => '<img src="/images/tv/Dhuhr.png" class="prayer-icon" alt="" />'],
                    ['key' => 'ashar', 'name' => 'Ashar', 'time' => $todayTimes['ashar'] ?? '15:11', 'svg' => '<img src="/images/tv/Asr.png" class="prayer-icon" alt="" />'],
                    ['key' => 'maghrib', 'name' => 'Maghrib', 'time' => $todayTimes['maghrib'] ?? '18:00', 'svg' => '<img src="/images/tv/Maghrib.png" class="prayer-icon" alt="" />'],
                    ['key' => 'isya', 'name' => 'Isya', 'time' => $todayTimes['isya'] ?? '19:15', 'svg' => '<img src="/images/tv/Isya.png" class="prayer-icon" alt="" />'],
                ];
            @endphp

            <!-- Left Sidebar: 6 Prayer Rows -->
            <div class="tv-sidebar">
                @foreach($prayers as $p)
                    <div data-prayer-key="{{ $p['key'] }}" data-prayer-time="{{ $p['time'] }}" class="card card-prayer">
                        <div class="card-body">
                            <div style="display: flex; justify-content: space-between; align-items: center; width: 100%;">
                                <p class="prayer">{{ $p['name'] }}</p>
                                {!! $p['svg'] !!}
                            </div>
                            <div>
                                <p class="prayer-time-text">{{ $p['time'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Right Main Area -->
            <div class="tv-main-content">
                <!-- Top Marquee / Header -->
                <div class="tv-header-bar">
                    <div class="marquee-content" style="overflow: hidden; white-space: nowrap; width: 100%;">
                        <h1 id="runningTextDisplay" style="font-size: 20px; font-weight: 500; color: #2c3520; margin: 0; display: inline-block;">
                            {{ $mosque->name ?? 'Masjid' }} • Mode: {{ ucfirst($displayMode ?? 'normal') }} • Ahlan wa sahlan, selamat datang di jadwal shalat dan informasi masjid.
                        </h1>
                    </div>
                </div>

                <!-- Carousel / Slideshow / Hero Photo -->
                <div class="carousel-slide-container">
                    @php
                        $mediaList = $media ?? collect();
                        if ($mediaList->isEmpty()) {
                            $mediaList = collect([
                                (object)['url' => asset('images/tv/browse-1.jpg'), 'title' => 'Mosque 1'],
                                (object)['url' => asset('images/tv/browse-2.jpg'), 'title' => 'Mosque 2'],
                            ]);
                        }
                    @endphp

                    @foreach($mediaList as $index => $item)
                        @php
                            $url = is_object($item) ? ($item->url ?? '') : ($item['url'] ?? '');
                            $isPng = str_contains(strtolower($url), '.png');
                        @endphp
                        <div class="fade-slide {{ $index === 0 ? 'active' : '' }} {{ $isPng ? 'bg-dark d-flex align-items-center justify-content-center' : '' }}">
                            <img src="{{ $url }}" style="width: 100%; height: 100%; object-fit: cover;" alt="Slide {{ $index + 1 }}">
                        </div>
                    @endforeach

                    {{-- Kajian / Upcoming Events Slide -->>
                    <div class="fade-slide info-slide {{ ($displayMode ?? 'normal') === 'kajian' ? 'active' : '' }}">
                        <div class="info-slide-content">
                            <h2>Kajian & Acara Terdekat</h2>
                            @if(isset($upcomingEvents) && $upcomingEvents->isNotEmpty())
                                @foreach($upcomingEvents as $ev)
                                    <div class="info-item">
                                        <strong>{{ \\Carbon\\Carbon::parse($ev->start_at)->translatedFormat('l, d M Y H:i') }}</strong> — {{ $ev->title }}
                                        @if($ev->location) <span style="opacity: 0.8;">({{ $ev->location }})</span> @endif
                                    </div>
                                @endforeach
                            @else
                                <div class="info-item">Belum ada kegiatan/kajian yang dijadwalkan dalam waktu dekat.</div>
                            @endif
                        </div>
                    </div>

                    {{-- Finance Summary Slide --}}
                    <div class="fade-slide info-slide {{ ($displayMode ?? 'normal') === 'laporan' ? 'active' : '' }}">
                        <div class="info-slide-content">
                            <h2>Ringkasan Kas 30 Hari Terakhir</h2>
                            @php
                                $inc = $financeSummary['income']['total'] ?? ($financeSummary['income'] ?? 0);
                                $exp = $financeSummary['expense']['total'] ?? ($financeSummary['expense'] ?? 0);
                                $net = is_numeric($inc) && is_numeric($exp) ? ($inc - $exp) : 0;
                            @endphp
                            <div class="info-item">Pemasukan: <strong>Rp {{ number_format(is_array($inc) ? ($inc['total'] ?? 0) : $inc, 0, ',', '.') }}</strong></div>
                            <div class="info-item">Pengeluaran: <strong>Rp {{ number_format(is_array($exp) ? ($exp['total'] ?? 0) : $exp, 0, ',', '.') }}</strong></div>
                            <div class="info-item">Saldo Net: <strong>Rp {{ number_format($net, 0, ',', '.') }}</strong></div>
                        </div>
                    </div>

                    <!-- Floating Countdown Card on Right -->
                    <div class="floating-card">
                        <div style="font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #f8ffe9; opacity: 0.75; margin-bottom: 2px;">MENUJU</div>
                        <div id="prayerName" style="font-size: 42px; font-weight: 600; line-height: 1.1; color: #f8ffe9; margin: 0;">-</div>
                        <div id="countdown" style="font-size: 64px; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.1; color: #f8ffe9; margin: 0;">00:00:00</div>
                    </div>
                </div>

                <!-- Bottom Metadata Bar (3 Cards) -->
                <div class="tv-bottom-bar">
                    <!-- Card 1: Mosque & City -->
                    <div class="card card-bottom" style="flex: 1;">
                        <div class="card-body text-center">
                            <p id="mosqueNameDisplay" class="mosque-title">{{ $mosque->name ?? 'Masjid Utama' }}</p>
                            <p id="mosqueAddressDisplay" class="mosque-subtitle">{{ $mosque->address ?? 'Kota Jakarta' }}</p>
                        </div>
                    </div>

                    <!-- Card 2: Dual Dates -->
                    <div class="card card-bottom" style="flex: 1.2;">
                        <div class="card-body text-center">
                            <div id="gregorianDate" class="date-text-greg">-</div>
                            <div id="hijriDate" class="date-text-hijri">-</div>
                        </div>
                    </div>

                    <!-- Card 3: Live Clock -->
                    <div class="card card-bottom" style="flex: 1; border-radius: 20px;">
                        <div class="card-body text-center">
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

        const displayMode = "{{ $displayMode ?? 'normal' }}";
        const isFridayMode = {{ $isFridayActive ? 'true' : 'false' }};
        const slideIntervalSeconds = 10;

        let prayerTimes = {
            subuh: "{{ $todayTimes['subuh'] ?? '04:07' }}",
            syuruq: "{{ $todayTimes['terbit'] ?? ($todayTimes['syuruq'] ?? '05:26') }}",
            dzuhur: "{{ $todayTimes['dzuhur'] ?? '11:46' }}",
            ashar: "{{ $todayTimes['ashar'] ?? '15:11' }}",
            maghrib: "{{ $todayTimes['maghrib'] ?? '18:00' }}",
            isya: "{{ $todayTimes['isya'] ?? '19:15' }}"
        };

        // Slideshow rotation
        let slides = document.querySelectorAll('.fade-slide');
        let currentSlide = 0;
        if (slides.length > 1) {
            setInterval(() => {
                slides[currentSlide].classList.remove('active');
                currentSlide = (currentSlide + 1) % slides.length;
                slides[currentSlide].classList.add('active');
            }, slideIntervalSeconds * 1000);
        }

        function updateDates() {
            const now = new Date();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            document.getElementById('gregorianDate').textContent = now.toLocaleDateString('id-ID', options);

            try {
                const hijriOptions = { day: 'numeric', month: 'long', year: 'numeric', calendar: 'islamic-umalqura' };
                let hijriStr = new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', hijriOptions).format(now);
                hijriStr = hijriStr.replace(/\\s+H$/i, '').trim();
                document.getElementById('hijriDate').textContent = hijriStr + ' H';
            } catch (e) {
                document.getElementById('hijriDate').textContent = '';
            }
        }

        function checkPrayerStateAndCountdown() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('liveClock').textContent = `${hours}:${minutes}:${seconds}`;

            const nowTotalSec = now.getHours() * 3600 + now.getMinutes() * 60 + now.getSeconds();
            const prayersList = [
                { key: 'subuh', name: 'Subuh', time: prayerTimes.subuh },
                { key: 'dzuhur', name: (isFridayMode ? 'Jumat' : 'Dzuhur'), time: prayerTimes.dzuhur },
                { key: 'ashar', name: 'Ashar', time: prayerTimes.ashar },
                { key: 'maghrib', name: 'Maghrib', time: prayerTimes.maghrib },
                { key: 'isya', name: 'Isya', time: prayerTimes.isya },
            ];

            // Determine next prayer and countdown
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

            for (let p of allPrayersWithSyuruq) {
                if (!p.time) continue;
                const parts = p.time.split(':');
                if (parts.length < 2) continue;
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

            document.getElementById('prayerName').textContent = nextPrayer.name;

            const diffMs = nextPrayerTimeDate - now;
            if (diffMs > 0) {
                const h = Math.floor(diffMs / (1000 * 60 * 60));
                const m = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60));
                const s = Math.floor((diffMs % (1000 * 60)) / 1000);
                document.getElementById('countdown').textContent = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            } else {
                document.getElementById('countdown').textContent = "00:00:00";
            }

            document.querySelectorAll('.card-prayer').forEach(card => {
                card.classList.remove('active-prayer');
                const key = card.getAttribute('data-prayer-key');
                if (nextPrayer && key === nextPrayer.key) {
                    card.classList.add('active-prayer');
                }
            });
        }

        setInterval(checkPrayerStateAndCountdown, 1000);
        setInterval(updateDates, 60000);
        updateDates();
        checkPrayerStateAndCountdown();
    </script>
</body>
</html>
