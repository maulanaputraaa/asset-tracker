# AETS — Asset & Equipment Tracking System

Pelacakan aset multi-tenant berbasis QR untuk perusahaan dengan banyak site dan gudang.

- **backend/** — Laravel 13 REST API (Sanctum token, MySQL, RBAC admin/teknisi/karyawan)
- **web/** — Next.js 16 (App Router, TypeScript, Tailwind, shadcn/ui, React Query, Zustand)
- **mobile/** — Flutter scanner (login, daftar/detail aset, scan QR, lapor kerusakan, stock opname, antrean offline; job CI `mobile`)

## Fitur

| Modul | Keterangan |
|---|---|
| Aset | CRUD, filter status/kategori/site, pencarian, pagination, riwayat status & lokasi, QR label PDF bertanda tangan HMAC |
| Transfer | Draft → Approved → In Transit → Received; validasi aset milik tenant & berada di site asal; terhubung approval workflow |
| Approval | Request multi-step, keputusan Approve/Reject/RequestChanges + komentar; pemohon tidak boleh menyetujui miliknya (SOD) |
| Work order | Preventive/Corrective/Inspection; start/complete mengubah status aset (Under Maintenance ↔ Available) |
| Laporan kerusakan | Foto, status, tindak lanjut; Triage membuat work order Corrective + assign teknisi |
| Stock opname | Sesi per site, bandingkan tercatat vs temuan |
| Biaya & anggaran | Biaya aset, budget per kategori |
| Jadwal pemeliharaan | Per aset / kategori |
| Master data | Site, lokasi, kategori, departemen, vendor, pengguna |
| Lain-lain | Scan QR, audit log, dashboard ringkasan |

## Akun demo (hasil `php artisan db:seed`)

| Peran | Email | Password |
|---|---|---|
| Admin | admin@demo.com | password |
| Teknisi | teknisi@demo.com | password |
| Karyawan | karyawan@demo.com | password |

Seeder membuat tenant `default`, site `SITE-001` (Gudang Utama) dan `SITE-002` (Gudang Cabang), kategori, vendor, departemen, dan aset demo — idempoten.

## Menjalankan lokal (Windows + Laragon)

Backend (port 8011; 8000 dipakai proyek lain):

```powershell
cd backend
composer install
copy .env.example .env
php artisan key:generate
# set DB_DATABASE=asset_tracker, DB_USERNAME=root, DB_PASSWORD= (sesuai MySQL lokal)
php artisan migrate --seed
php artisan serve --port=8011
php artisan reverb:start --host=127.0.0.1 --port=8080   # WebSocket notifikasi real-time
php artisan queue:work                                   # worker laporan PDF/Excel async
php artisan schedule:work                                # scheduler: health:check tiap menit (alert via log)
```

Health check: `GET http://127.0.0.1:8011/api/health` → `200 {"status":"ok","checks":{"app":true,"database":true,"queue":true,"reverb":true}}`, atau `503` + `status:"degraded"` bila ada yang mati (queue = heartbeat worker < 120 detik). Command `php artisan health:check` untuk uptime monitor eksternal; exit 1 + `Log::error` saat ada yang gagal.

Push notification FCM (HTTP v1): isi `FIREBASE_CREDENTIALS` di `backend/.env` dengan path absolut file service account Firebase (di luar repo, jangan commit). Kosong = push dilewati + `Log::warning`, aplikasi tetap jalan. Endpoint `POST /device-tokens` (auth Sanctum, body `{token, platform}`) dan `DELETE /device-tokens` (body `{token}`); klien Flutter mendaftarkan FID (Firebase Installation ID, tanpa `:`), backend mengirim FID lewat field `fid` dan token registrasi lama (mengandung `:`) lewat field `token`; push "Approval baru" dikirim ke approver satu tenant lewat queue saat pengajuan dibuat. Di app mobile, ketuk notifikasi approval membuka inbox Persetujuan (tombol Setujui/Tolak untuk admin/teknisi).

Web (port 3000):

```powershell
cd web
npm ci
# .env.local:
#   NEXT_PUBLIC_API_URL=http://127.0.0.1:8011/api
#   NEXT_PUBLIC_TENANT_ID=1
#   NEXT_PUBLIC_REVERB_WS=ws://127.0.0.1:8080
#   NEXT_PUBLIC_REVERB_KEY=aetslocal
npm run dev
```

Buka `http://localhost:3000` (landing publik), lalu `/login` dengan akun demo.

## Test & CI

```powershell
cd backend
php artisan test        # 37 test, 271 assertion — butuh DB MySQL asset_tracker_test
```

`backend/phpunit.xml` memakai koneksi MySQL `asset_tracker_test` (bukan `:memory:`). Buat database kosong sebelum menjalankan test:

```sql
CREATE DATABASE asset_tracker_test;
```

Web:

```powershell
cd web
npx tsc --noEmit
npm run build
```

CI (`.github/workflows/ci.yml`): job `backend` (MySQL 8 service, PHP 8.4, `php artisan test`), job `web` (Node 22, `npm ci`, `tsc`, `vitest`, `npm run build`), dan job `mobile` (Flutter 3.50.3, `flutter analyze`, `flutter test`, `flutter build web`) jalan di setiap push/PR.

## Alur demo transfer (AC10)

1. Login `admin@demo.com`.
2. Menu **Transfer** → pilih aset & site asal, site tujuan **Gudang Cabang**, (opsional) lokasi tujuan → **Buat Draft**.
3. **Setujui** → **Dispatch** (aset jadi `In Transit`) → **Receive** (aset pindah site, kembali `Available`).

## Documentasi serah terima

- `docs/PANDUAN_ADMIN.md` — operasional admin: akun, master data, workflow, backup/restore, monitoring, service latar belakang.
- `docs/PANDUAN_PENGGUNA.md` — panduan harian teknisi & karyawan (web dan mobile).
- `docs/SERAH_TERIMA.md` — checklist serah terima + batas garansi dan dukungan.

Monitoring eksternal (uptime 24/7 + alert email) disambungkan saat deploy: arahkan UptimeRobot ke
`https://<domain>/api/health` (interval 1 menit, alert ke email admin); alert error aplikasi via
`LOG_SLACK_WEBHOOK_URL` + `LOG_STACK=daily,slack`.

## Acceptance criteria (PRD v1.3)

| AC | Status | Bukti |
|---|---|---|
| AC1–AC6 | Lulus | `backend/tests/Feature/{TenantIsolationRbacTest,TransferFlowTest,ApprovalWorkflowTest,WorkOrderTest}.php` |
| AC7 audit log | Lulus | `TenantIsolationRbacTest.php` |
| AC8 dashboard | Lulus | `test_dashboard_numbers_match_database_for_logged_in_tenant` |
| AC9 CI | Lulus | run terakhir di GitHub Actions (backend + web + mobile) hijau |
| AC10 landing + akun demo + transfer | Sebagian | Landing publik + alur transfer terverifikasi lokal; deploy belum |
| AC11 fitur Tahap D teruji | Lulus | feature test FCM/approval/transfer/damage report; CI hijau |
| AC12 rate limit + keamanan | Lulus | throttle login/register, SecurityHeaders, `composer audit` / `npm audit` di CI |
| AC13 backup + restore | Sebagian | `backup:run`/`backup:restore`, `BackupRestoreTest` lulus; jadwal harian 02:00 aktif lokal, prod menunggu deploy |
| AC14 monitoring | Sebagian | `GET /api/health`, `health:check` per menit + log; alert eksternal menunggu deploy |
| AC15 serah terima | Sebagian | `docs/PANDUAN_ADMIN.md`, `docs/PANDUAN_PENGGUNA.md`, `docs/SERAH_TERIMA.md`; akun/URL produksi diisi saat deploy |

## Belum dikerjakan

Tahap C: deploy, video demo, deskripsi/topik repo GitHub. Tahap D tersisa: notifikasi real-time web (Reverb), push FCM (butuh kredensial Firebase), laporan PDF/Excel async di UI, approval multi-level konfigurable, biometrik. Celah UI tersisa: komponen shadcn (`toast`, `dialog`, `table`, `select`) belum dipakai konsisten.
