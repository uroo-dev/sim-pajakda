# sim-pajakda

Aplikasi web Sistem Informasi Manajemen Pajak Daerah (SIM-PAJAKDA) berbasis
Laravel untuk 9 jenis pajak daerah (5 PBJT, Reklame, Air Tanah, MBLB, Walet).

## Tech Stack

- PHP `^8.3` (butuh ekstensi `pdo_mysql` / `pdo_sqlite`)
- Laravel Framework `^13.x`
- Sanctum (autentikasi API token)
- MySQL/MariaDB (dev), SQLite in-memory (test)
- Tailwind CSS `^4.0` & Vite `^8.0` (tampilan web)

## Local Setup

```bash
composer run setup
php artisan db:seed
composer run dev
```

## Akun Demo (password semua: `password`)

| Role | Email |
|------|-------|
| Super Admin | `admin@sim-pajakda.test` |
| Petugas Pendaftaran | `petugas@sim-pajakda.test` |
| Petugas Pendataan | `pendataan@sim-pajakda.test` |
| Verifikator / Penetap | `verifikator@sim-pajakda.test` |
| Kasir / Bendahara | `kasir@sim-pajakda.test` |
| Pimpinan | `pimpinan@sim-pajakda.test` |
| Wajib Pajak (portal) | `wp@sim-pajakda.test` |

## Konsep Arsitektur

- **Controller API** di `app/Http/Controllers/Api/V1` (semua endpoint di bawah `/api/v1`).
- **Model & migration** memakai skema lengkap 9 jenis pajak; seluruh tarif, denda,
  jatuh tempo, dan periode berbasis konfigurasi (master), bukan ditulis permanen.
- **Tanpa Service & tanpa Form Request**: seluruh logika (tarif aktif, jatuh tempo,
  periode pajak, denda, penerbitan billing, nomor dokumen NPWPD/NOPD/kode billing,
  validasi request) ditulis sebagai **method privat di controller** masing-masing.
  Controller terkait: `SptpdController`, `KetetapanController`, `PendataanObjekController`,
  `PengingatController`, `ObjekPajakController`, `BillingController`, `PembayaranController`,
  `WajibPajakController` (API & web), serta controller master/auth/user.
- **Format respons** seragam: `{ "success": bool, "message": string, "data": ... }`.

## Alur Utama & Endpoint

Login API: `POST /api/v1/auth/login` `{ email, password }` → `data.token`.

| Modul | Endpoint utama |
|-------|----------------|
| WP | `GET/POST /api/v1/wajib-pajak`, `POST /{id}/submit|verify|reject|nonaktif|aktifkan` |
| Objek Pajak | `GET/POST /api/v1/objek-pajak`, `POST /{id}/submit|verify|reject|nonaktif|aktifkan` |
| SPTPD (SELF) | `GET/POST /api/v1/sptpd`, `POST /api/v1/sptpd/{id}/pemeriksaan` |
| Pendataan (OFFICIAL) | `GET/POST /api/v1/pendataan`, `POST /{id}/kirim|tolak|lampiran` |
| Ketetapan SKPD | `GET /api/v1/ketetapan/antrean`, `GET /api/v1/ketetapan`, `POST /api/v1/ketetapan/tetapkan`, `POST /api/v1/ketetapan/{id}/pembetulan` |
| Billing | `GET /api/v1/billing`, `GET /api/v1/billing/cari`, `POST /api/v1/billing/{id}/hitung-denda` |
| Pembayaran | `GET/POST /api/v1/pembayaran`, `POST /api/v1/pembayaran/simulasi` |
| Pembatalan | `GET/POST /api/v1/pembatalan`, `POST /{id}/setujui|tolak` (Pimpinan) |
| Rekonsiliasi Kas | `GET /api/v1/rekonsiliasi`, `POST /api/v1/rekonsiliasi/tutup` |
| Pengingat WA | `GET /api/v1/pengingat/belum-lapor`, `POST /api/v1/pengingat/kirim` |
| Dashboard | `GET /api/v1/dashboard?tahun=&bulan=&jenis_pajak_id=` |
| Laporan | `GET /api/v1/laporan/{penerimaan|tunggakan|sptpd|ketetapan|data-induk|rekonsiliasi}?format=csv` |

## Antarmuka Web dan Alur Layanan

Setelah login, pengguna dengan akses pimpinan masuk ke Dashboard. Navigasi utama tampil di setiap halaman lama maupun baru, dan menu disaring berdasarkan permission role. Pengguna dapat mengikuti alur melalui tombol pada detail dokumen, tanpa mengetik alamat endpoint:

- **SELF**: Wajib Pajak → Objek Pajak → SPTPD → Billing → Pembayaran → Bukti pembayaran.
- **OFFICIAL**: Objek Pajak → Pendataan → Antrean Ketetapan → SKPD → Billing → Pembayaran.
- **Pembetulan**: buka detail SKPD → isi dasar pengenaan dan alasan → sistem membuat ketetapan baru dan menandai billing lama dibatalkan.
- **Kasir**: cari/buka billing → catat pembayaran → buat rekonsiliasi kas.
- **Verifikator**: buka antrean ketetapan atau objek SELF yang belum melapor → proses verifikasi/pengingat.
- **Pimpinan**: dashboard, laporan CSV, dan persetujuan pembatalan.

Dokumen PDF dibuka di tab baru dari halaman detail: SPTPD, SKPD, billing, bukti pembayaran, kartu NPWPD, dan kartu NOPD. Kartu hanya dapat dicetak setelah nomor resmi terbit dan statusnya aktif.

## Pengujian

```bash
composer test
php artisan test --filter=AlurPajakDaerahTest
```

`tests/Feature/AlurPajakDaerahTest.php` menguji skenario demo wajib: SELF sampai
LUNAS, OFFICIAL reklame + SKPD, keterlambatan + denda otomatis, pembatalan
berizin, perubahan tarif, dashboard/laporan/CSV, pengingat WA, serta
verifikasi WP/OP menerbitkan NPWPD/NOPD.

## Aturan Penting

- Pajak OFFICIAL tidak boleh menerbitkan billing sebelum SKPD ditetapkan.
- Pajak SELF tidak melewati penetapan; SPTPD langsung membentuk billing.
- Dokumen resmi tidak dihapus; pembatalan mengubah status dan tercatat di audit log.
- Perubahan tarif/denda di master tidak mengubah snapshot dokumen yang sudah terbit.
