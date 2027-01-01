<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#143b5d">
    <title>@yield('title', 'SIM PAJAKDA') | SIM PAJAKDA</title>
    <style>
        :root{color-scheme:light;--ink:#172b3d;--muted:#607184;--line:#dce4eb;--paper:#f3f6f8;--surface:#fff;--accent:#176b59;--accent-dark:#105343;--nav:#143b5d;--radius:10px}
        *{box-sizing:border-box}
        html{scroll-behavior:smooth}
        body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:var(--paper);margin:0;color:var(--ink);font-size:14px;line-height:1.55}
        a{color:#145c78;text-decoration:none}
        a:hover{text-decoration:underline}
        :focus-visible{outline:3px solid #d18a28;outline-offset:2px}
        .skip-link{position:absolute;left:-10000px;top:8px;background:#fff;padding:10px;z-index:10}.skip-link:focus{left:10px}
        .site-header{background:var(--nav);color:#fff;box-shadow:0 3px 14px rgba(20,59,93,.13)}
        .masthead{max-width:1440px;margin:auto;padding:12px 24px 8px;display:flex;align-items:center;justify-content:space-between;gap:14px}
        .brand{display:flex;align-items:center;gap:10px;color:#fff;font-weight:750;letter-spacing:.02em;font-size:16px;white-space:nowrap}
        .brand-mark{width:30px;height:30px;display:grid;place-items:center;border:1px solid rgba(255,255,255,.55);border-radius:8px;font-size:12px;font-weight:800}
        .account{display:flex;align-items:center;gap:12px;color:#d9e7f2;font-size:12px}.account a{color:#fff}.account form{margin:0}
        .account button{background:transparent;border:1px solid #9bb3c7;color:#fff;border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer}
        .nav-shell{border-top:1px solid rgba(255,255,255,.13)}
        .main-nav{max-width:1440px;margin:auto;padding:0 16px;display:flex;align-items:center;gap:3px;overflow-x:auto;scrollbar-width:thin;white-space:nowrap}
        .main-nav a{color:#d9e7f2;padding:10px 11px;font-size:12px;border-bottom:2px solid transparent;white-space:nowrap}
        .main-nav a:hover,.main-nav a[aria-current=page]{color:#fff;background:rgba(255,255,255,.08);text-decoration:none;border-bottom-color:#94d1bb}
        .container{max-width:1360px;margin:0 auto;padding:26px 24px 44px}
        .card{background:var(--surface);padding:22px;border-radius:var(--radius);box-shadow:0 5px 18px rgba(32,61,83,.055);margin-bottom:18px;border:1px solid #e8edf1}
        .top-bar{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px}
        h1{font-size:24px;line-height:1.2;letter-spacing:-.025em;margin:0;color:#17364f}h2{font-size:16px;line-height:1.3;margin:0 0 12px;color:#17364f}h3{font-size:14px;margin:12px 0}
        .muted{color:var(--muted);font-size:12px}.dashboard-heading{display:flex;justify-content:space-between;align-items:center;gap:16px;margin:0 0 20px}.dashboard-heading p{margin:6px 0}.dashboard-heading .muted:first-child{font-size:10px;letter-spacing:.12em;font-weight:700}
        table{width:100%;border-collapse:collapse;font-size:13px;margin-top:12px}th,td{padding:10px 11px;border-bottom:1px solid #e8edf1;text-align:left;vertical-align:top}th{background:#f5f8fa;font-weight:650;font-size:11px;color:#516477}tbody tr:hover{background:#fafcfd}
        .table-wrap{width:100%;overflow-x:auto}
        .btn{padding:8px 13px;border:1px solid transparent;border-radius:7px;cursor:pointer;font-size:12px;font-weight:650;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;white-space:nowrap;color:#fff;line-height:1.35;transition:background-color .18s ease,transform .18s ease,border-color .18s ease}
        .btn:hover{text-decoration:none;transform:translateY(-1px)}.btn:active{transform:translateY(1px)}
        .btn-primary{background:var(--accent)}.btn-primary:hover{background:var(--accent-dark)}.btn-secondary{background:#52677b}.btn-secondary:hover{background:#3e5265}.btn-success{background:#26704f}.btn-success:hover{background:#1b5b3e}.btn-danger{background:#a83c36}.btn-danger:hover{background:#8c2e2a}.btn-warning{background:#926019}.btn-warning:hover{background:#754b12}.btn-sm{padding:5px 8px;font-size:11px}
        .alert{padding:11px 14px;border-radius:7px;margin:0 0 14px;font-size:13px}.alert-success{background:#e5f3ed;color:#15563e;border:1px solid #c8e5d7}.alert-error{background:#fff0ee;color:#8f2f28;border:1px solid #f1cfca}
        .filter{display:flex;gap:10px;margin:16px 0;align-items:end;flex-wrap:wrap}.filter label{display:grid;gap:4px;min-width:145px}.filter select,.filter input,.form-control{padding:9px 10px;border:1px solid #c7d2dc;border-radius:7px;font-size:13px;width:100%;background:#fff;color:var(--ink)}.filter input{max-width:340px}.filter .muted{font-size:11px}
        .badge{padding:3px 8px;border-radius:5px;font-size:10px;font-weight:700;white-space:nowrap;background:#e8eef3;color:#40586b}.badge-aktif,.badge-lunas,.badge-dilaporkan,.badge-ditetapkan,.badge-disetujui,.badge-berhasil,.badge-sesuai{background:#dff1e7;color:#15563e}.badge-draft,.badge-belum_bayar,.badge-menunggu,.badge-menunggu_penetapan,.badge-menunggu_verifikasi{background:#fff0d6;color:#80520e}.badge-ditolak,.badge-dibatalkan,.badge-nonaktif,.badge-terlambat,.badge-gagal,.badge-diperbaiki{background:#f9e3e1;color:#8f2f28}.badge-info{background:#deedf5;color:#20536a}
        .grid{display:grid;gap:14px}.grid-2{grid-template-columns:repeat(auto-fit,minmax(260px,1fr))}.grid-4{grid-template-columns:repeat(auto-fit,minmax(190px,1fr))}.stat{background:#fff;border-radius:9px;padding:16px;border:1px solid #e2e9ee}.stat .label{font-size:11px;color:var(--muted)}.stat .value{font-size:20px;font-weight:750;margin-top:4px;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}.metric-grid{margin-bottom:18px}.metric-note{font-size:11px;color:var(--muted);margin-top:5px}.stat-inline{display:flex;align-items:center;gap:12px;margin:14px 0}.dashboard-columns{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(300px,.85fr);gap:14px}.progress{height:7px;background:#e8eef1;border-radius:10px;overflow:hidden;min-width:80px;margin-bottom:4px}.progress span{display:block;height:100%;background:var(--accent);border-radius:10px}
        .quick-links{display:grid;gap:0}.quick-links a,.list-row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:11px 0;border-bottom:1px solid #edf1f4;color:var(--ink)}.quick-links a:last-child,.list-row:last-child{border-bottom:0}.quick-links a span{color:#71889a;font-size:11px;font-variant-numeric:tabular-nums}.quick-links a strong,.list-row strong{display:block;font-size:12px}.quick-links a small,.list-row small{display:block;color:var(--muted);font-size:11px}.empty-state{padding:24px 12px;text-align:center;color:#4b6173}.empty-state p{margin:5px 0}.detail-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:0 20px;margin-top:16px}.detail-item{padding:10px 0;border-bottom:1px solid #edf1f4;min-width:0}.detail-item span,.detail-item strong{display:block;overflow-wrap:anywhere}.detail-item span{font-size:11px;color:var(--muted);text-transform:capitalize}.detail-item strong{font-size:13px;font-weight:600;margin-top:3px}.summary-strip{display:flex;gap:18px;flex-wrap:wrap;margin-top:18px;padding:14px;background:#f4f8fa;border-radius:8px}.summary-strip div{min-width:150px}.summary-strip span,.summary-strip strong,.summary-strip small{display:block}.summary-strip span,.summary-strip small{font-size:11px;color:var(--muted)}.summary-strip strong{font-size:13px;margin:2px 0}
        .form-row{margin-bottom:14px}.form-row label{display:block;font-size:12px;font-weight:650;color:#354b5e;margin-bottom:5px}.form-row small{font-size:11px;color:var(--muted)}.workflow-form{max-width:800px;margin:24px 0 0}.workflow-form textarea{min-height:84px;resize:vertical}.inline-form{display:inline}.actions{display:flex;gap:7px;flex-wrap:wrap;align-items:center}.pagination{margin-top:15px;font-size:12px}.report-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.report-link{background:#fff;border:1px solid #e2e9ee;border-radius:9px;padding:18px;display:grid;grid-template-columns:38px 1fr 18px;gap:14px;align-items:start;color:var(--ink);transition:transform .18s ease,border-color .18s ease}.report-link:hover{transform:translateY(-2px);border-color:#9bbbac;text-decoration:none}.report-index{font-variant-numeric:tabular-nums;color:var(--accent);font-weight:750}.report-link h2{margin:0 0 6px}.report-link p{font-size:12px;color:var(--muted);margin:0}.report-link>strong{font-size:20px;color:var(--accent)}
        @media(max-width:900px){.dashboard-columns{grid-template-columns:1fr}.main-nav{padding:0 10px}.main-nav a{padding:10px 9px}}
        @media(max-width:640px){.masthead{padding:10px 14px}.container{padding:18px 14px 32px}.account span{display:none}.dashboard-heading{align-items:flex-start;flex-direction:column}.dashboard-heading h1{font-size:21px}.card{padding:16px}.report-grid{grid-template-columns:1fr}.filter label{width:100%}.filter input{max-width:none}.summary-strip{display:grid;grid-template-columns:1fr 1fr}.top-bar{align-items:flex-start}.main-nav{overflow-x:auto}}
        @media(prefers-reduced-motion:reduce){html{scroll-behavior:auto}.btn,.report-link{transition:none}}
    </style>
    @stack('styles')
</head>
<body>
<a class="skip-link" href="#main-content">Lewati navigasi</a>
@auth
@php
    $pengguna = auth()->user();
    $beranda = $pengguna->hasRole('WAJIB_PAJAK') ? route('portal.dashboard') : route('dashboard');
@endphp
<header class="site-header">
    <div class="masthead">
        <a class="brand" href="{{ $beranda }}"><span class="brand-mark">PD</span><span>SIM PAJAKDA</span></a>
        <div class="account"><span>{{ $pengguna->name }} · {{ $pengguna->role?->nama_role ?? 'Pengguna' }}</span><a href="{{ route('profile') }}">Profil</a><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Keluar</button></form></div>
    </div>
    <div class="nav-shell"><nav class="main-nav" aria-label="Navigasi utama">
        @if($pengguna->hasRole('WAJIB_PAJAK'))
            <a href="{{ route('portal.dashboard') }}" @if(request()->routeIs('portal.dashboard')) aria-current="page" @endif>Ringkasan</a>
            <a href="{{ route('portal.objek-pajak.index') }}" @if(request()->routeIs('portal.objek-pajak.*')) aria-current="page" @endif>Objek Pajak</a>
            <a href="{{ route('portal.sptpd.index') }}" @if(request()->routeIs('portal.sptpd.*')) aria-current="page" @endif>Lapor SPTPD</a>
            <a href="{{ route('portal.ketetapan.index') }}" @if(request()->routeIs('portal.ketetapan.*')) aria-current="page" @endif>Ketetapan</a>
            <a href="{{ route('portal.billing.index') }}" @if(request()->routeIs('portal.billing.*')) aria-current="page" @endif>Billing</a>
            <a href="{{ route('portal.pembayaran.index') }}" @if(request()->routeIs('portal.pembayaran.*')) aria-current="page" @endif>Riwayat Bayar</a>
        @endif
        @if($pengguna->hasRole('PETUGAS_PENDAFTARAN'))
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Ringkasan</a>
            <a href="{{ route('wajib-pajak.index') }}" @if(request()->routeIs('wajib-pajak.*')) aria-current="page" @endif>Wajib Pajak</a>
            <a href="{{ route('objek-pajak.index') }}" @if(request()->routeIs('objek-pajak.*')) aria-current="page" @endif>Objek Pajak</a>
        @endif
        @if($pengguna->hasRole('SUPER_ADMIN'))
            <a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>Ringkasan</a>
            <a href="{{ route('users.index') }}" @if(request()->routeIs('users.*')) aria-current="page" @endif>Pengguna</a>
            <a href="{{ route('master.jenis-pajak.index') }}" @if(request()->routeIs('master.jenis-pajak.*')) aria-current="page" @endif>Jenis Pajak</a>
            <a href="{{ route('master.tarif-pajak.index') }}" @if(request()->routeIs('master.tarif-pajak.*')) aria-current="page" @endif>Tarif Pajak</a>
            <a href="{{ route('master.kecamatan.index') }}" @if(request()->routeIs('master.kecamatan.*')) aria-current="page" @endif>Kecamatan</a>
            <a href="{{ route('master.kelurahan.index') }}" @if(request()->routeIs('master.kelurahan.*')) aria-current="page" @endif>Kelurahan</a>
            <a href="{{ route('master.aturan-jatuh-tempo.index') }}" @if(request()->routeIs('master.aturan-jatuh-tempo.*')) aria-current="page" @endif>Jatuh Tempo</a>
            <a href="{{ route('master.aturan-denda.index') }}" @if(request()->routeIs('master.aturan-denda.*')) aria-current="page" @endif>Denda</a>
            <a href="{{ route('master.target-pajak.index') }}" @if(request()->routeIs('master.target-pajak.*')) aria-current="page" @endif>Target</a>
            <a href="{{ route('audit-logs.index') }}" @if(request()->routeIs('audit-logs.*')) aria-current="page" @endif>Audit log</a>
        @endif
    </nav></div>
</header>
@endauth
<main id="main-content" class="container">
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="alert alert-error" role="alert">{{ $errors->first() }}</div>@endif
    @yield('content')
</main>
</body>
</html>
