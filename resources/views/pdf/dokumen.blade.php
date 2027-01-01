<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 28mm 22mm 24mm; }
    body { font-family: DejaVu Sans, sans-serif; color: #172033; font-size: 11px; line-height: 1.55; }
    .kop { text-align: center; border-bottom: 3px double #183b63; padding-bottom: 12px; margin-bottom: 22px; }
    .kop strong { display: block; font-size: 15px; letter-spacing: .5px; }
    .kop span { display: block; color: #586579; font-size: 10px; }
    h1 { text-align: center; font-size: 16px; margin: 0 0 4px; text-transform: uppercase; }
    .nomor { text-align: center; margin-bottom: 22px; color: #46566b; }
    h2 { font-size: 12px; border-bottom: 1px solid #c9d2dc; padding-bottom: 5px; margin: 18px 0 8px; color: #183b63; }
    table { width: 100%; border-collapse: collapse; }
    td { padding: 5px 7px; border-bottom: 1px solid #e5e9ef; vertical-align: top; }
    td:first-child { width: 34%; color: #586579; }
    td:nth-child(2) { width: 3%; }
    .signature { width: 42%; margin: 42px 0 0 auto; text-align: center; }
    .signature-space { height: 58px; }
    .footer { position: fixed; bottom: -13mm; left: 0; right: 0; color: #758195; text-align: right; font-size: 9px; }
</style>
</head>
<body>
    <header class="kop"><strong>PEMERINTAH DAERAH</strong><strong>BADAN PENDAPATAN DAERAH</strong><span>Dokumen administrasi pajak daerah</span></header>
    <h1>{{ $judul }}</h1>
    <div class="nomor">Nomor: {{ $nomor }}</div>
    <p>Dokumen ini diterbitkan melalui Sistem Informasi Manajemen Pajak Daerah sebagai catatan administrasi resmi.</p>
    @foreach($bagian as $judulBagian => $field)
        <h2>{{ $judulBagian }}</h2>
        <table><tbody>@forelse($field as $label=>$value)<tr><td>{{ $label }}</td><td>:</td><td>{{ filled($value) ? $value : '-' }}</td></tr>@empty<tr><td colspan="3">Tidak ada informasi tambahan.</td></tr>@endforelse</tbody></table>
    @endforeach
    <div class="signature"><div>Dicetak pada {{ $tanggalCetak }}</div><div class="signature-space"></div><strong>Pejabat yang berwenang</strong><div>Badan Pendapatan Daerah</div></div>
    <div class="footer">SIM PAJAKDA | {{ $tanggalCetak }}</div>
</body>
</html>
