{{-- Sengaja mandiri agar tetap dapat ditampilkan tanpa Vite, sesi, atau database. --}}
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="referrer" content="no-referrer">
    <title>{{ $kode }} · {{ $judul }} · Unit OHS</title>
    <style>
        * { box-sizing: border-box }
        body { margin: 0; min-height: 100vh; min-height: 100dvh; padding: 1.25rem;
            display: grid; place-items: center; background: #eff4fa; color: #102440;
            font: 1rem/1.6 system-ui, sans-serif }
        main { display: grid; width: min(100%, 58rem); grid-template-columns: 2fr 3fr;
            background: white; border: 1px solid #d8e2ef; border-radius: 1.25rem;
            overflow: hidden; box-shadow: 0 18px 56px #17335e14 }
        .foto { display: flex; align-items: end; padding: 2rem; color: #fff;
            background: linear-gradient(180deg, #122c5600 20%, #082042f2),
                url("{{ asset('assets/img/login-pabrik.png') }}") 38% center/cover, #183968 }
        .kode { font-weight: 750; font-size: 5.25rem; line-height: 1.05; letter-spacing: -.05em }
        .kode::before { content: ""; display: block; width: 2.6rem; height: .25rem; margin-bottom: .75rem; background: #93c5fd }
        section { padding: clamp(1.5rem, 5vw, 3.5rem) }
        header { display: flex; align-items: center; gap: .75rem; font-size: .875rem; font-weight: 700; line-height: 1.45 }
        small { display: block; color: #536680; font-size: .8125rem; font-weight: 500 }
        h1 { font-size: clamp(1.6rem, 3vw, 2.125rem); line-height: 1.14; margin: 2.5rem 0 .875rem; letter-spacing: -.035em }
        p { color: #465973; margin: 0 0 1.75rem }
        a { display: inline-flex; align-items: center; gap: .875rem; padding: .75rem 1.25rem; background: #1d4ed8;
            color: white; text-decoration: none; border-radius: .625rem; font-size: .9375rem; font-weight: 600 }
        a:hover { background: #1e40af }
        a:focus-visible { outline: 3px solid #2563eb; outline-offset: 4px }
        @media (max-width: 42rem) {
            body { padding: 1rem }
            main { grid-template-columns: 1fr }
            .foto { min-height: 9rem; padding: 1.25rem 1.5rem; background-position: center }
            .kode { font-size: 3.25rem }
            h1 { margin-top: 1.75rem }
        }
    </style>
</head>
<body>
    <main>
        <div class="foto"><div class="kode"><span>{{ $kode }}</span></div></div>
        <section>
            <header>
                <img src="{{ asset('assets/img/logo-semen-tonasa.png') }}" alt="" width="44" height="44">
                <div>PT. Semen Tonasa<small>Unit Occupational Health &amp; Safety</small></div>
            </header>
            <h1>{{ $judul }}</h1>
            <p>{{ $pesan }}</p>
            <a href="{{ url($tujuan ?? '/') }}">
                {{ $aksi }}
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 12h16m-6-6 6 6-6 6"/>
                </svg>
            </a>
        </section>
    </main>
</body>
</html>
