<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Identitas Relawan Qurban</title>
    <style>
        @page { size: 95mm 135mm; margin: 0; }
        * { box-sizing: border-box; }
        html, body { width: 95mm; height: 135mm; margin: 0; padding: 0; }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #173b36;
            background: #ffffff;
        }
        .card {
            position: relative;
            width: 95mm;
            height: 135mm;
            overflow: hidden;
            page-break-after: always;
            background: #fff;
            border: 0.7mm solid #d7b56d;
        }
        .card:last-child { page-break-after: auto; }
        .top { height: 32mm; padding: 7mm 8mm 5mm; color: #fff; background: #0d4a42; }
        .brand { display: table; width: 100%; }
        .brand-logo, .brand-copy { display: table-cell; vertical-align: middle; }
        .brand-logo { width: 14mm; height: 14mm; }
        .brand-logo img { width: 13mm; height: 13mm; object-fit: contain; background: #fff; border-radius: 50%; }
        .brand-mark { width: 13mm; height: 13mm; border: 0.5mm solid #d7b56d; border-radius: 50%; text-align: center; line-height: 12mm; color: #d7b56d; font-size: 16pt; font-weight: bold; }
        .brand-copy { padding-left: 3mm; }
        .eyebrow { margin: 0 0 1mm; color: #d7b56d; font-size: 7pt; font-weight: bold; letter-spacing: 1px; text-transform: uppercase; }
        .mosque { margin: 0; color: #fff; font-size: 12pt; font-weight: bold; }
        .event { margin: 1mm 0 0; color: #d7eee7; font-size: 7.5pt; }
        .accent { height: 2mm; background: #d7b56d; }
        .content { padding: 7mm 8mm 0; }
        .photo { width: 30mm; height: 30mm; margin: 0 auto 5mm; border: 1.2mm solid #d7b56d; border-radius: 50%; overflow: hidden; background: #e8f2ee; text-align: center; }
        .photo img { width: 100%; height: 100%; object-fit: cover; }
        .initials { color: #0d4a42; font-size: 22pt; font-weight: bold; line-height: 28mm; }
        .label { margin: 0 0 1mm; color: #7b8e88; font-size: 7pt; letter-spacing: .6px; text-transform: uppercase; }
        .name { min-height: 12mm; margin: 0; color: #0d4a42; font-size: 17pt; font-weight: bold; line-height: 1.12; text-align: center; }
        .role { display: inline-block; margin: 3mm auto 5mm; padding: 1.5mm 4mm; border-radius: 5mm; background: #e8f2ee; color: #0d4a42; font-size: 8.5pt; font-weight: bold; text-transform: capitalize; }
        .role-wrap { text-align: center; }
        .details { width: 100%; border-top: .3mm solid #dce7e3; border-bottom: .3mm solid #dce7e3; padding: 3mm 0; }
        .detail { display: table; width: 100%; margin: 1.3mm 0; }
        .detail-label, .detail-value { display: table-cell; font-size: 8pt; }
        .detail-label { width: 35%; color: #7b8e88; }
        .detail-value { color: #173b36; font-weight: bold; text-align: right; }
        .verification { display: table; width: 100%; margin-top: 5mm; }
        .qr, .verify-copy { display: table-cell; vertical-align: middle; }
        .qr { width: 25mm; height: 25mm; text-align: left; }
        .qr svg { width: 23mm; height: 23mm; }
        .verify-copy { padding-left: 3mm; color: #60756f; font-size: 7pt; line-height: 1.45; }
        .verify-copy strong { display: block; margin-bottom: 1mm; color: #0d4a42; font-size: 8pt; }
        .footer { position: absolute; right: 0; bottom: 0; left: 0; min-height: 13mm; padding: 3mm 8mm; background: #f1f7f4; color: #60756f; font-size: 6.5pt; line-height: 1.35; }
        .footer strong { color: #0d4a42; }
    </style>
</head>
<body>
@foreach($volunteers as $volunteer)
    @php
        $mosque = $volunteer->mosque;
        $mosqueName = $mosque?->name ?: 'MasjidOS';
        $roleLabels = ['penyembelih' => 'Tim Penyembelihan', 'administrasi' => 'Administrasi', 'distribusi' => 'Tim Distribusi', 'dokumentasi' => 'Dokumentasi'];
        $role = $roleLabels[$volunteer->role_type] ?? ucfirst((string) $volunteer->role_type);
        $photo = data_get($volunteer, 'photo_url') ?: data_get($volunteer, 'avatar_url') ?: data_get($volunteer, 'user.avatar_url');
        $initials = collect(preg_split('/\s+/', trim((string) $volunteer->name)))->filter()->map(fn ($part) => mb_substr($part, 0, 1))->take(2)->implode('');
        $year = now()->year;
    @endphp
    <section class="card">
        <header class="top">
            <div class="brand">
                <div class="brand-logo">
                    @if($mosque?->logo_url)
                        <img src="{{ $mosque->logo_url }}" alt="Logo {{ $mosqueName }}">
                    @else
                        <div class="brand-mark">M</div>
                    @endif
                </div>
                <div class="brand-copy">
                    <p class="eyebrow">Kartu Identitas Resmi</p>
                    <p class="mosque">{{ $mosqueName }}</p>
                    <p class="event">Relawan Qurban {{ $year }}</p>
                </div>
            </div>
        </header>
        <div class="accent"></div>
        <main class="content">
            <div class="photo">
                @if($photo)
                    <img src="{{ $photo }}" alt="Foto {{ $volunteer->name }}">
                @else
                    <span class="initials">{{ $initials ?: 'R' }}</span>
                @endif
            </div>
            <p class="label" style="text-align:center;">Nama relawan</p>
            <h1 class="name">{{ $volunteer->name }}</h1>
            <div class="role-wrap"><span class="role">{{ $role }}</span></div>
            <div class="details">
                <div class="detail"><span class="detail-label">Nomor ID</span><span class="detail-value">REL-{{ str_pad((string) $volunteer->id, 5, '0', STR_PAD_LEFT) }}</span></div>
                <div class="detail"><span class="detail-label">Periode</span><span class="detail-value">Qurban {{ $year }}</span></div>
                <div class="detail"><span class="detail-label">Status</span><span class="detail-value">{{ $volunteer->is_active ? 'Aktif' : 'Tidak aktif' }}</span></div>
            </div>
            @if($volunteer->qr_token)
                <div class="verification">
                    <div class="qr">{!! QrCode::size(90)->margin(0)->generate($volunteer->qr_token) !!}</div>
                    <div class="verify-copy"><strong>Validasi relawan</strong>Pindai kode untuk memeriksa keabsahan kartu dan data relawan.</div>
                </div>
            @endif
        </main>
        <footer class="footer"><strong>{{ $mosqueName }}</strong>{{ $mosque?->phone ? ' · '.$mosque->phone : '' }}<br>Kartu ini berlaku selama kegiatan Qurban {{ $year }}.</footer>
    </section>
@endforeach
</body>
</html>
