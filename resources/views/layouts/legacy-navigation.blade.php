@auth
<style>
    .legacy-navigation{background:#143b5d;color:#fff;padding:0 20px;font:13px system-ui,sans-serif;box-shadow:0 3px 12px rgba(20,59,93,.12)}
    .legacy-navigation .legacy-brand{max-width:1360px;margin:auto;padding:10px 0 7px;display:flex;justify-content:space-between;align-items:center;gap:14px;font-weight:700}
    .legacy-navigation .legacy-links{max-width:1360px;margin:auto;display:flex;gap:4px;overflow-x:auto;white-space:nowrap;border-top:1px solid rgba(255,255,255,.15)}
    .legacy-navigation a{color:#e2edf5;text-decoration:none;padding:9px 10px;display:inline-block;font-size:12px;border-bottom:2px solid transparent}
    .legacy-navigation a:hover{color:#fff;background:rgba(255,255,255,.08);text-decoration:none;border-bottom-color:#94d1bb}
    @media(max-width:640px){.legacy-navigation{padding:0 12px}.legacy-navigation .legacy-brand{font-size:12px}}
</style>
<header class="legacy-navigation">
    <div class="legacy-brand"><a href="{{ auth()->user()->hasRole('WAJIB_PAJAK') ? route('portal.dashboard') : route('dashboard') }}">SIM PAJAKDA</a><span>{{ auth()->user()->name }} · {{ auth()->user()->role?->nama_role }}</span></div>
    <nav class="legacy-links" aria-label="Navigasi utama">
        @if(auth()->user()->hasRole('WAJIB_PAJAK'))
            <a href="{{ route('portal.dashboard') }}">Ringkasan</a><a href="{{ route('portal.objek-pajak.index') }}">Objek Pajak</a><a href="{{ route('portal.sptpd.index') }}">SPTPD</a><a href="{{ route('portal.ketetapan.index') }}">Ketetapan</a><a href="{{ route('portal.billing.index') }}">Billing</a><a href="{{ route('portal.pembayaran.index') }}">Riwayat Pembayaran</a>
        @else
            <a href="{{ route('dashboard') }}">Ringkasan</a><a href="{{ route('wajib-pajak.index') }}">Wajib Pajak</a><a href="{{ route('objek-pajak.index') }}">Objek Pajak</a>
            @if(auth()->user()->hasRole('SUPER_ADMIN'))<a href="{{ route('users.index') }}">Pengguna</a><a href="{{ route('master.jenis-pajak.index') }}">Master Pajak</a><a href="{{ route('audit-logs.index') }}">Audit log</a>@endif
        @endif
        <a href="{{ route('profile') }}">Profil</a>
    </nav>
</header>
@endauth
