# Panduan Admin AETS

Panduan operasional untuk admin klien: akun, pengguna, data master, backup, dan pemantauan.

## 1. Masuk dan akun

- Alamat web: `https://<domain-klien>/login` (lokal: `http://localhost:3000/login`).
- Akun admin klien dibuat saat serah terima. **Segera ganti password** saat login pertama (menu **Pengguna** → ubah).
- Peran:
  - **Admin** — semua menu, termasuk pengguna, master data, workflow approval, audit log.
  - **Teknisi** — transfer, work order, laporan kerusakan, approval; tidak boleh mengelola pengguna/master data.
  - **Karyawan** — membaca aset, scan QR, mengajukan transfer, melapor kerusakan.

## 2. Data master (menu Master Data)

Isi berurutan: **Site / Gudang** → **Kategori** → **Lokasi** → **Departemen** → **Vendor** → **Pengguna**.
Aset wajib terikat satu site dan satu kategori. Kode aset dibuat otomatis (`AST-<tahun>-<urut>`).

## 3. Workflow approval multi-level (menu Workflow Approval)

- Tipe yang tersedia: Transfer, Work Order, Aset, Cost, Stock Opname.
- Setiap langkah memilih approver berdasarkan **role** (`admin`, `teknisi`) atau **user** tertentu.
- Workflow aktif dipakai untuk pengajuan baru; pemohon tidak dapat menyetujui pengajuannya sendiri.

## 4. Backup dan restore (harian, 02:00)

- Backup otomatis: `php artisan backup:run` (dijadwalkan 02:00) → `storage/app/backups/backup-*.sql.gz`.
- Retensi: `BACKUP_RETENTION_DAYS` di `.env` (bawaan 7 hari).
- Backup manual: `php artisan backup:run`.
- Restore: `php artisan backup:restore` (pakai file terbaru) atau `php artisan backup:restore --force <file>`. Tanpa `--force` diminta konfirmasi. **Restore menimpa seluruh database — hentikan dulu trafik lalu jalankan.**
- Salin folder `storage/app/backups` ke luar server (mis. Google Drive/objek storage) secara berkala; backup di server yang sama bukan backup.

## 5. Pemantauan (health check + alert)

- `GET https://<domain-klien>/api/health` → `200 {"status":"ok","checks":{"app":true,"database":true,"queue":true,"reverb":true}}`; `503` bila ada yang mati.
- `php artisan health:check` (exit 1 bila gagal, menulis `Log::error`). Jadwalkan tiap menit via cron scheduler server.
- Uptime eksternal gratis (UptimeRobot): monitor URL `/api/health`, interval 1 menit, alert ke email admin.
- Alert error ke Slack: isi `LOG_SLACK_WEBHOOK_URL` dan `LOG_STACK=daily,slack` di `.env`, lalu `php artisan config:clear`.
- Log aplikasi: `storage/logs/laravel-*.log`.

## 6. Layanan latar belakang yang harus jalan

- `php artisan queue:work` — laporan PDF/Excel dan push notifikasi (map: `queue:work --tries=3`).
- `php artisan reverb:start --host=127.0.0.1 --port=8080` — notifikasi real-time web.
- Scheduler: cron `* * * * * cd /path/backend && php artisan schedule:run` (menjalankan `health:check` tiap menit dan `backup:run` 02:00).
- Seluruhnya dapat dijalankan sebagai service systemd/supervisor agar hidup kembali setelah reboot.

## 7. Audit dan pemeliharaan

- **Audit Log** mencatat perubahan data penting.
- Perbarui dependensi tiap bulan: `composer audit`, `npm audit --omit=dev`, lalu `sudo apt update` di server.
