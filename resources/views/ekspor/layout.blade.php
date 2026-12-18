<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>@yield('judul') · @yield('periode')</title>
    <style>
        @page { margin: 37pt 36pt 56pt; }
        body { font: 9pt/1.35 "DejaVu Sans", sans-serif; margin: 0; color: #132942; }
        header { border-top: 4pt solid #2563eb; padding-top: 10pt; }
        footer { position: fixed; bottom: -35pt; width: 100%; padding-top: 8pt; border-top: 1pt solid #ccd9e5; font-size: 8pt; color: #536681; }
        h1 { font-size: 21pt; margin: 5pt 0 12pt; letter-spacing: -0.6pt; }
        h2 { font-size: 12pt; margin: 16pt 0 6pt; page-break-after: avoid; }
        .unit { font-weight: bold; color: #1d4ed8; letter-spacing: 1pt; font-size: 8pt; }
        .bulan { float: right; font-weight: bold; }
        .note { color: #526680; font-size: 8pt; margin: 6pt 0; }
        .panel { background: #eff6ff; border-left: 3pt solid #2563eb; padding: 9pt; margin-top: 9pt; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8.3pt; }
        tr { page-break-inside: avoid; }
        th,td { padding: 4.6pt 5pt; vertical-align: middle; text-align: right; overflow-wrap: break-word; }
        th { background: #15345d; color: white; font-size: 7.7pt; }
        th:first-child,td:first-child { text-align: left; }
        tbody tr:nth-child(even) { background: #f1f5f9; }
        tbody td { border-bottom: .5pt solid #dbe5ef; }
        .angka td { background: #143459; text-align: left; vertical-align: top; padding: 10pt; color: #ccdef7; }
        .angka strong { display: block; font-size: 16pt; color: white; }
        .angka td:first-child { background: #1d53c1; }
        .baik { color: #067555; font-weight: bold; }
        .kurang { color: #ad3c22; font-weight: bold; }
        .tren th, .tren td { text-align: center; padding: 5pt 1pt; font-size: 7.4pt; }
        .padat td { padding: 2.9pt 5pt; }
        .halaman { page-break-before: always; }
        .halaman h2 { margin-top: 0; }
    </style>
</head>
<body>
    <footer>Internal Unit OHS · PT Semen Tonasa &nbsp; / &nbsp; Dicetak {{ now('Asia/Makassar')->format('d/m/Y H:i') }} WITA</footer>
    <header>
        <span class="bulan">@yield('periode')</span>
        <div class="unit">PT SEMEN TONASA &nbsp; / &nbsp; UNIT OHS</div>
        <h1>@yield('judul')</h1>
    </header>
    @yield('isi')
</body>
</html>
