<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Favicon & PWA Icons -->
        <link rel="icon" type="image/svg+xml" href="/favicon.svg">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="shortcut icon" href="/favicon.ico">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        <!-- PWA & Mobile Meta Tags -->
        <meta name="theme-color" content="#059669">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="MasjidOS">
        <meta name="application-name" content="MasjidOS">
        <meta name="msapplication-TileColor" content="#059669">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&display=swap" rel="stylesheet" />

        @php
            $prayerService = app(\App\Services\PrayerTimeService::class);
            $bladePrayerTimes = $prayerService->getTodayPrayerTimes();
            $bladeIsNight = $prayerService->isNightMode($bladePrayerTimes);
        @endphp
        <!-- Anti-FOUC Dark Mode Init Script (Asia/Jakarta Prayer Schedule) -->
        <script>
            (function() {
                try {
                    var serverPrayer = @json($bladePrayerTimes);
                    var serverIsNight = {{ $bladeIsNight ? 'true' : 'false' }};
                    var stored = localStorage.getItem('masjidos_theme') || 'auto';

                    if (serverPrayer) {
                        try {
                            localStorage.setItem('masjidos_prayer_times', JSON.stringify({
                                date: serverPrayer.date,
                                maghrib: serverPrayer.maghrib,
                                terbit: serverPrayer.terbit || serverPrayer.syuruq,
                                syuruq: serverPrayer.syuruq || serverPrayer.terbit
                            }));
                        } catch (e) {}
                    }

                    var isDark = false;
                    if (stored === 'dark') {
                        isDark = true;
                    } else if (stored === 'light') {
                        isDark = false;
                    } else {
                        // Auto mode: check Asia/Jakarta current time
                        var maghrib = (serverPrayer && serverPrayer.maghrib) ? serverPrayer.maghrib : '17:55';
                        var syuruq = (serverPrayer && (serverPrayer.syuruq || serverPrayer.terbit)) ? (serverPrayer.syuruq || serverPrayer.terbit) : '05:40';

                        var nowStr = null;
                        try {
                            nowStr = new Intl.DateTimeFormat('en-GB', {
                                timeZone: 'Asia/Jakarta',
                                hour: '2-digit',
                                minute: '2-digit',
                                hour12: false
                            }).format(new Date());
                        } catch (err) {}

                        if (nowStr) {
                            isDark = (nowStr >= maghrib || nowStr < syuruq);
                        } else {
                            isDark = serverIsNight;
                        }
                    }

                    var docEl = document.documentElement;
                    if (isDark) {
                        docEl.classList.add('dark');
                        docEl.setAttribute('data-theme', 'dark');
                    } else {
                        docEl.classList.remove('dark');
                        docEl.setAttribute('data-theme', 'light');
                    }

                    var meta = document.querySelector('meta[name="theme-color"]');
                    if (meta) {
                        meta.setAttribute('content', isDark ? '#0f172a' : '#059669');
                    }
                } catch (e) {
                    console.error('Anti-FOUC theme error', e);
                }
            })();
        </script>

        <!-- Scripts -->
        @routes
        <script>
            if (typeof window !== 'undefined' && typeof Ziggy !== 'undefined') {
                Ziggy.url = window.location.origin;
                Ziggy.port = window.location.port ? parseInt(window.location.port) : null;
            }
        </script>
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
