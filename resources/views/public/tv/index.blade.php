<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwal Shalat & TV Display - {{ $mosque->name ?? 'Masjid' }}</title>
    <link href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700" rel="stylesheet" />
    <link href="{{ asset('css/tv.css') }}?v={{ filemtime(public_path('css/tv.css')) }}" rel="stylesheet" type="text/css" />
    <script src="https://code.jquery.com/jquery-3.6.1.min.js"></script>
</head>
<body>

    <div id="tvCanvas" data-active-mode="{{ $activeMode ?? 'normal' }}" data-effective-mode="{{ $effectiveMode ?? 'normal' }}">
        <!-- Offline Indicator -->
        <div id="offlineIndicator">● Mode Luring</div>

        <!-- Unmute Hint for Audio -->
        @if(isset($tvSettings['sound_enabled']) && $tvSettings['sound_enabled'])
            <div id="unmuteHint">
                🔊 Klik di mana saja untuk mengaktifkan suara alarm
            </div>
        @endif

        <!-- Fullscreen Adzan / Iqomah / Sholat / Khutbah Overlay -->
        <div id="fullscreenOverlay">
            <div id="overlayContent" style="text-align: center; padding: 40px; max-width: 1200px;">
                <h1 id="overlayTitle" style="font-size: 64px; font-weight: 700; margin-bottom: 24px; color: #f8ffe9; font-family: 'Poppins', sans-serif;">WAKTU ADZAN SUBUH</h1>
                <div id="overlayTimer" style="font-size: 110px; font-family: monospace; font-weight: 800; letter-spacing: 2px; margin: 30px 0; color: #f8ffe9;">03:00</div>
                <p id="overlayMessage" style="font-size: 28px; margin-top: 20px; color: #d1dcbc; font-family: 'Poppins', sans-serif;">Silakan bersiap untuk menunaikan shalat berjamaah.</p>
            </div>
        </div>

        <div class="tv-wrapper">
            @php
                $isFridayActive = $isFridayMode ?? false;
                $prayers = [
                    ['key' => 'subuh', 'name' => 'Subuh', 'time' => $prayerTimes['subuh'] ?? '04:07', 'svg' => '<img src="/images/tv/Fajr.png" class="prayer-icon" alt="" />'],
                    ['key' => 'syuruq', 'name' => 'Syuruq', 'time' => $prayerTimes['terbit'] ?? ($prayerTimes['syuruq'] ?? '05:26'), 'svg' => '<img src="/images/tv/Shurq.png" class="prayer-icon" alt="" />'],
                    ['key' => 'dzuhur', 'name' => ($isFridayActive ? 'Jumat' : 'Dzuhur'), 'time' => $prayerTimes['dzuhur'] ?? '11:46', 'svg' => '<img src="/images/tv/Dhuhr.png" class="prayer-icon" alt="" />'],
                    ['key' => 'ashar', 'name' => 'Ashar', 'time' => $prayerTimes['ashar'] ?? '15:11', 'svg' => '<img src="/images/tv/Asr.png" class="prayer-icon" alt="" />'],
                    ['key' => 'maghrib', 'name' => 'Maghrib', 'time' => $prayerTimes['maghrib'] ?? '18:00', 'svg' => '<img src="/images/tv/Maghrib.png" class="prayer-icon" alt="" />'],
                    ['key' => 'isya', 'name' => 'Isya', 'time' => $prayerTimes['isya'] ?? '19:15', 'svg' => '<img src="/images/tv/Isya.png" class="prayer-icon" alt="" />'],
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
                        <h1 id="runningTextDisplay" style="font-size: 20px; font-weight: 500; color: #2c3520; margin: 0; display: inline-block;">{{ $runningText }}</h1>
                    </div>
                </div>

                <!-- Carousel / Slideshow / Hero Photo -->
                <div class="carousel-slide-container">
                    @foreach($media as $index => $item)
                        @php
                            $url = is_object($item) ? $item->url : $item['url'];
                            $isPng = str_contains(strtolower($url), '.png');
                        @endphp
                        <div class="fade-slide {{ $index === 0 ? 'active' : '' }} {{ $isPng ? 'bg-dark d-flex align-items-center justify-content-center' : '' }}">
                            <img src="{{ $url }}" style="width: 100%; height: 100%; object-fit: cover;" alt="Slide {{ $index + 1 }}">
                        </div>
                    @endforeach

                    @if(isset($events) && $events->isNotEmpty())
                        <div class="fade-slide info-slide">
                            <div class="info-slide-content">
                                <h2>Kajian & Acara Terdekat</h2>
                                @foreach($events as $ev)
                                    <div class="info-item">
                                        <strong>{{ \Carbon\Carbon::parse($ev->start_at)->translatedFormat('l, d M Y H:i') }}</strong> — {{ $ev->title }}
                                        @if($ev->location) <span style="opacity: 0.8;">({{ $ev->location }})</span> @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(isset($financeSummary) && !empty($financeSummary) && (($financeSummary['income'] ?? 0) > 0 || ($financeSummary['expense'] ?? 0) > 0))
                        <div class="fade-slide info-slide">
                            <div class="info-slide-content">
                                <h2>Ringkasan Kas 30 Hari</h2>
                                <div class="info-item">Pemasukan: <strong>Rp {{ number_format($financeSummary['income'] ?? 0, 0, ',', '.') }}</strong></div>
                                <div class="info-item">Pengeluaran: <strong>Rp {{ number_format($financeSummary['expense'] ?? 0, 0, ',', '.') }}</strong></div>
                                <div class="info-item">Saldo Net: <strong>Rp {{ number_format($financeSummary['net'] ?? 0, 0, ',', '.') }}</strong></div>
                            </div>
                        </div>
                    @endif

                    @if(isset($officers) && $officers->isNotEmpty())
                        <div class="fade-slide info-slide">
                            <div class="info-slide-content">
                                <h2>Petugas Shalat Hari Ini</h2>
                                @foreach($officers as $off)
                                    @php
                                        $prayerName = $off->prayer_name ?? $off->title ?? 'Shalat';
                                        if ($isFridayActive && strtolower($prayerName) === 'dzuhur') {
                                            $prayerName = 'Jumat';
                                        }
                                        $imam = $off->imam_name ?? $off->person_name ?? '-';
                                        $muadzin = $off->muadzin_name ?? null;
                                        $khatib = $off->khatib_name ?? null;
                                    @endphp
                                    <div class="info-item">
                                        <strong>{{ ucfirst($prayerName) }}</strong>: Imam: {{ $imam }}
                                        @if($muadzin) | Muadzin: {{ $muadzin }} @endif
                                        @if($khatib) | Khatib: {{ $khatib }} @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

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
                            <p id="mosqueAddressDisplay" class="mosque-subtitle">{{ $mosque->address ?? (isset($prayerTimes['city']) ? ucwords(strtolower($prayerTimes['city'])) : 'Kota Jakarta') }}</p>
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

    <!-- Scripts for Slideshow, Clock, Countdown, and Adzan/Iqomah State Machine & Canvas Scaling -->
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

        // Settings from server
        const tvSettings = @json($tvSettings);
        const adzanSeconds = tvSettings.adzan_seconds || 180;
        const iqomahMinutesMap = tvSettings.iqomah_minutes || {
            subuh: 10, dzuhur: 10, ashar: 10, maghrib: 7, isya: 10
        };
        const sholatMinutes = tvSettings.sholat_minutes || 10;
        const slideIntervalSeconds = {{ $slideInterval ?? 10 }};
        const isFridayMode = {{ ($isFridayMode ?? false) ? 'true' : 'false' }};
        const jumatMinutes = {{ $jumatMinutes ?? 60 }};
        const soundEnabled = {{ (($tvSettings['sound_enabled'] ?? false)) ? 'true' : 'false' }};
        const prebeepSeconds = {{ $tvSettings['prebeep_seconds'] ?? 300 }};
        const beepVolume = {{ $tvSettings['beep_volume'] ?? 0.5 }};

        let audioCtx = null;
        let audioArmed = false;
        let lastPreBeepKey = null;
        let lastIqomahZeroKey = null;

        function playBeep(freq = 880, duration = 0.2) {
            if (!soundEnabled || !audioArmed) return;
            try {
                if (!audioCtx) {
                    audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                }
                if (audioCtx.state === 'suspended') {
                    audioCtx.resume();
                }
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
                    if (!audioCtx) {
                        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
                    }
                    audioCtx.resume().then(() => {
                        audioArmed = true;
                        if (hintEl) hintEl.style.display = 'none';
                    });
                } catch(e) {}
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

        // Offline Caching & Hydration
        const CACHE_KEY = 'tv_display_payload_cache';
        function saveCache(data) {
            try {
                localStorage.setItem(CACHE_KEY, JSON.stringify({
                    timestamp: Date.now(),
                    data: data
                }));
            } catch(e) {}
        }

        function hydrateFromCache() {
            try {
                const cached = localStorage.getItem(CACHE_KEY);
                if (cached) {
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
                }
            } catch(e) {}
            return false;
        }

        hydrateFromCache();

        // Slideshow rotation
        let slideIntervalId = null;
        function initSlideshow() {
            const slides = document.querySelectorAll('.fade-slide');
            let currentSlide = 0;
            if (slides.length > 1) {
                if (slideIntervalId) clearInterval(slideIntervalId);
                slideIntervalId = setInterval(() => {
                    slides[currentSlide].classList.remove('active');
                    currentSlide = (currentSlide + 1) % slides.length;
                    slides[currentSlide].classList.add('active');
                }, slideIntervalSeconds * 1000);
            }
        }
        initSlideshow();

        // Parse simulation query param ?simulate=HH:MM
        const urlParams = new URLSearchParams(window.location.search);
        const simulateParam = urlParams.get('simulate');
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
                const d = new Date(baseSimulateDate.getTime() + elapsed * 1000);
                return d;
            }
            return new Date();
        }

        // Format dates in Indonesian
        function updateDates() {
            const now = getCurrentTime();
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            const gregStr = now.toLocaleDateString('id-ID', options);
            document.getElementById('gregorianDate').textContent = gregStr;

            try {
                const hijriOptions = { day: 'numeric', month: 'long', year: 'numeric', calendar: 'islamic-umalqura' };
                let hijriStr = new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', hijriOptions).format(now);
                hijriStr = hijriStr.replace(/\s+H$/i, '').trim();
                document.getElementById('hijriDate').textContent = hijriStr + ' H';
            } catch (e) {
                document.getElementById('hijriDate').textContent = '';
            }
        }

        // Active state machine & countdown derived purely from time
        function checkPrayerStateAndCountdown() {
            const now = getCurrentTime();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            const currentTimeStr = `${hours}:${minutes}:${seconds}`;

            document.getElementById('liveClock').textContent = currentTimeStr;

            if (hours === "00" && minutes === "05" && seconds === "00") {
                if (navigator.onLine) {
                    window.location.reload();
                }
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

            for (let p of prayersList) {
                const [pH, pM] = p.time.split(':').map(Number);
                const pStartSec = pH * 3600 + pM * 60;
                const adzanSecs = adzanSeconds;
                const iqomahMins = (iqomahMinutesMap[p.key] !== undefined ? iqomahMinutesMap[p.key] : 10);
                const iqomahSecs = iqomahMins * 60;
                const isJumatDzuhur = p.key === 'dzuhur' && isFridayMode;
                const sholatSecs = isJumatDzuhur ? (jumatMinutes * 60) : (sholatMinutes * 60);

                const adzanEnd = pStartSec + adzanSecs;
                const iqomahEnd = adzanEnd + iqomahSecs;
                const sholatEnd = iqomahEnd + sholatSecs;

                // Pre-adzan beep check
                if (soundEnabled && prebeepSeconds > 0) {
                    const preBeepTime = pStartSec - prebeepSeconds;
                    if (nowTotalSec === preBeepTime) {
                        const beepKey = p.key + '_' + now.toDateString();
                        if (lastPreBeepKey !== beepKey) {
                            lastPreBeepKey = beepKey;
                            playBeep(880, 0.4);
                        }
                    }
                }

                if (nowTotalSec >= pStartSec && nowTotalSec < adzanEnd) {
                    const remaining = adzanEnd - nowTotalSec;
                    showOverlay('adzan', p.name, remaining);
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
                    const remaining = sholatEnd - nowTotalSec;
                    showOverlay(isJumatDzuhur ? 'khutbah' : 'sholat', p.name, remaining);
                    activeStateFound = true;
                    break;
                }
            }

            if (!activeStateFound) {
                document.getElementById('fullscreenOverlay').style.display = 'none';
            }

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

        function showOverlay(state, prayerName, remainingSecs) {
            const overlayEl = document.getElementById('fullscreenOverlay');
            const titleEl = document.getElementById('overlayTitle');
            const timerEl = document.getElementById('overlayTimer');
            const msgEl = document.getElementById('overlayMessage');

            overlayEl.style.display = 'flex';
            const remMin = String(Math.floor(remainingSecs / 60)).padStart(2, '0');
            const remSec = String(remainingSecs % 60).padStart(2, '0');
            timerEl.textContent = `${remMin}:${remSec}`;

            if (state === 'adzan') {
                titleEl.textContent = `WAKTU ADZAN ${prayerName.toUpperCase()}`;
                msgEl.textContent = `Silakan mengumandangkan adzan dan bersiap untuk shalat berjamaah.`;
            } else if (state === 'iqomah') {
                titleEl.textContent = `IQOMAH ${prayerName.toUpperCase()}`;
                msgEl.textContent = `Iqomah akan segera dikumandangkan. Luruskan dan rapatkan shaf.`;
            } else if (state === 'sholat') {
                titleEl.textContent = `SHOLAT SEDANG BERLANGSUNG`;
                msgEl.textContent = `Mohon luruskan dan rapatkan shaf, matikan atau silent HP.`;
            } else if (state === 'khutbah') {
                titleEl.textContent = `KHUTBAH JUMAT SEDANG BERLANGSUNG`;
                msgEl.textContent = `Khutbah Jumat sedang berlangsung — mohon tenang dan tidak berbicara.`;
            }
        }

        setInterval(checkPrayerStateAndCountdown, 1000);
        setInterval(updateDates, 60000);

        updateDates();
        checkPrayerStateAndCountdown();

        // Background data sync & offline handling & active mode watcher
        let currentActiveMode = "{{ $activeMode ?? 'normal' }}";

        function updateTvDisplay(data) {
            const canvas = document.getElementById('tvCanvas');
            if (canvas && data.active_mode) {
                canvas.setAttribute('data-active-mode', data.active_mode);
            }
            if (canvas && data.effective_mode) {
                canvas.setAttribute('data-effective-mode', data.effective_mode);
            }

            let slidesHtml = '';
            if (data.media && data.media.length > 0) {
                data.media.forEach((item, index) => {
                    const url = typeof item === 'object' ? item.url : item;
                    const isPng = url.toLowerCase().includes('.png');
                    slidesHtml += `
                        <div class="fade-slide ${index === 0 ? 'active' : ''} ${isPng ? 'bg-dark d-flex align-items-center justify-content-center' : ''}">
                            <img src="${url}" style="width: 100%; height: 100%; object-fit: cover;" alt="Slide ${index + 1}">
                        </div>
                    `;
                });
            }

            if (data.events && data.events.length > 0) {
                let eventsItems = '';
                data.events.forEach(ev => {
                    const dateStr = new Date(ev.start_at).toLocaleString('id-ID', { weekday: 'long', day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
                    eventsItems += `<div class="info-item"><strong>${dateStr}</strong> — ${ev.title}${ev.location ? ` <span style="opacity: 0.8;">(${ev.location})</span>` : ''}</div>`;
                });
                slidesHtml += `
                    <div class="fade-slide info-slide">
                        <div class="info-slide-content">
                            <h2>${'Kajian' + ' & Acara Terdekat'}</h2>
                            ${eventsItems}
                        </div>
                    </div>
                `;
            }

            if (data.finance_summary && (data.finance_summary.income > 0 || data.finance_summary.expense > 0)) {
                const formatRp = (val) => 'Rp ' + Number(val || 0).toLocaleString('id-ID');
                slidesHtml += `
                    <div class="fade-slide info-slide">
                        <div class="info-slide-content">
                            <h2>${'Ringkasan Kas' + ' 30 Hari'}</h2>
                            <div class="info-item">Pemasukan: <strong>${formatRp(data.finance_summary.income)}</strong></div>
                            <div class="info-item">Pengeluaran: <strong>${formatRp(data.finance_summary.expense)}</strong></div>
                            <div class="info-item">Saldo Net: <strong>${formatRp(data.finance_summary.net)}</strong></div>
                        </div>
                    </div>
                `;
            }

            if (data.officers && data.officers.length > 0) {
                let officerItems = '';
                data.officers.forEach(off => {
                    let prayerName = off.prayer_name || off.title || 'Shalat';
                    if (data.is_friday_mode && prayerName.toLowerCase() === 'dzuhur') {
                        prayerName = 'Jumat';
                    }
                    const imam = off.imam_name || off.person_name || '-';
                    const muadzin = off.muadzin_name ? ` | Muadzin: ${off.muadzin_name}` : '';
                    const khatib = off.khatib_name ? ` | Khatib: ${off.khatib_name}` : '';
                    officerItems += `<div class="info-item"><strong>${prayerName.charAt(0).toUpperCase() + prayerName.slice(1)}</strong>: Imam: ${imam}${muadzin}${khatib}</div>`;
                });
                slidesHtml += `
                    <div class="fade-slide info-slide">
                        <div class="info-slide-content">
                            <h2>${'Petugas Shalat' + ' Hari Ini'}</h2>
                            ${officerItems}
                        </div>
                    </div>
                `;
            }

            slidesHtml += `
                <div class="floating-card">
                    <div style="font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; color: #f8ffe9; opacity: 0.75; margin-bottom: 2px;">MENUJU</div>
                    <div id="prayerName" style="font-size: 42px; font-weight: 600; line-height: 1.1; color: #f8ffe9; margin: 0;">-</div>
                    <div id="countdown" style="font-size: 64px; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1.1; color: #f8ffe9; margin: 0;">00:00:00</div>
                </div>
            `;

            const container = document.querySelector('.carousel-slide-container');
            if (container) {
                container.innerHTML = slidesHtml;
                initSlideshow();
            }
        }

        function fetchTvData() {
            const urlParams = new URLSearchParams(window.location.search);
            const mosqueQuery = urlParams.get('mosque') ? `mosque=${urlParams.get('mosque')}` : '';
            const modeParam = urlParams.get('mode') ? `mode=${urlParams.get('mode')}` : (urlParams.get('preview') ? `preview=${urlParams.get('preview')}` : '');

            let queryParts = [];
            if (mosqueQuery) queryParts.push(mosqueQuery);
            if (modeParam) queryParts.push(modeParam);
            const queryString = queryParts.length > 0 ? '?' + queryParts.join('&') : '';
            
            fetch(`/jadwal-shalat/data${queryString}`)
                .then(res => {
                    if (!res.ok) throw new Error('Network response was not ok');
                    return res.json();
                })
                .then(data => {
                    if (data && data.prayer_times) {
                        const pt = data.prayer_times;
                        prayerTimes.subuh = pt.subuh || prayerTimes.subuh;
                        prayerTimes.syuruq = pt.terbit || pt.syuruq || prayerTimes.syuruq;
                        prayerTimes.dzuhur = pt.dzuhur || prayerTimes.dzuhur;
                        prayerTimes.ashar = pt.ashar || prayerTimes.ashar;
                        prayerTimes.maghrib = pt.maghrib || prayerTimes.maghrib;
                        prayerTimes.isya = pt.isya || prayerTimes.isya;

                        isFridayMode = data.is_friday_mode;

                        const hasForcedPreview = urlParams.has('preview') || urlParams.has('mode');
                        if (!hasForcedPreview && data.active_mode && data.active_mode !== currentActiveMode) {
                            currentActiveMode = data.active_mode;
                            const canvas = document.getElementById('tvCanvas');
                            if (canvas) {
                                canvas.style.transition = 'opacity 0.4s ease';
                                canvas.style.opacity = '0';
                                setTimeout(() => {
                                    updateTvDisplay(data);
                                    canvas.style.opacity = '1';
                                }, 400);
                            } else {
                                updateTvDisplay(data);
                            }
                        } else {
                            updateTvDisplay(data);
                        }

                        saveCache(data);
                        document.getElementById('offlineIndicator').style.display = 'none';
                    }
                })
                .catch(err => {
                    console.warn('Failed fetching tv data, running on cache:', err);
                    document.getElementById('offlineIndicator').style.display = 'block';
                });
        }

        setInterval(fetchTvData, 60000);
        fetchTvData();
    </script>
</body>
</html>
