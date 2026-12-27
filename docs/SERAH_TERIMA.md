# Checklist Serah Terima AETS

Diisi bersama perwakilan klien saat serah terima.

## Identitas proyek

- Nama klien: ______________________  PIC klien: ______________________
- Tanggal serah terima: ______________  Penyedia: ______________________
- URL produksi web: `______________________`
- URL API backend: `______________________`
- Server / hosting: ______________________  Domain & sertifikat HTTPS: ☐ aktif

## A. Akun dan akses

- [ ] Akun admin klien aktif (email: ______________), password diserahkan — ganti saat pertama masuk
- [ ] Akun teknisi/karyawan contoh atau awal dibuat sesuai data klien
- [ ] Kredensial server (SSH/panel hosting) diserahkan ke klien — ☐ ya
- [ ] Kunci/kredensial milik klien (SMTP, Firebase bila dipakai, domain) tercatat atas nama klien

## B. Data awal

- [ ] Site, kategori, lokasi, departemen, vendor, dan pengguna awal terisi
- [ ] Aset awal diimpor atau diinput; label QR sudah dicetak/ditempel
- [ ] Nomor kode aset sesuai kesepakatan (`AST-<tahun>-<urut>`)

## C. Fitur terverifikasi di produksi

- [ ] Login dan manajemen pengguna
- [ ] CRUD aset + label QR + scan QR (web & mobile)
- [ ] Transfer: draft → approval → dispatch → receive
- [ ] Approval multi-level berjalan sesuai workflow klien
- [ ] Work order: buat → mulai → selesai; status aset berubah
- [ ] Laporan kerusakan + tindak lanjut
- [ ] Stock opname: sesi → scan → finalisasi
- [ ] Dashboard, biaya aset, anggaran, jadwal maintenance, audit log
- [ ] Laporan PDF/Excel berjalan
- [ ] Notifikasi real-time web (Reverb) dan push mobile (bila Firebase diaktifkan)
- [ ] Aplikasi mobile terpasang dan login berhasil

## D. Keandalan

- [ ] Backup harian 02:00 berjalan (`storage/app/backups/backup-*.sql.gz` terisi)
- [ ] Retensi backup ≥ 7 hari (`BACKUP_RETENTION_DAYS=7`)
- [ ] Restore pernah diuji — tanggal uji: ______________
- [ ] Backup disalin ke luar server (lokasi: ______________)
- [ ] Scheduler cron aktif (`php artisan schedule:run`), queue worker dan Reverb berjalan sebagai service
- [ ] `GET /api/health` → 200 dan dimonitor eksternal (UptimeRobot / setara)
- [ ] Alert error melebihi log: ⯀ email via dashboard hosting  ⯀ Slack webhook  ⯀ lainnya: ______________

## E. Dokumentasi dan pelatihan

- [ ] `docs/PANDUAN_ADMIN.md` diserahkan
- [ ] `docs/PANDUAN_PENGGUNA.md` diserahkan
- [ ] `README.md` (cara menjalankan) diserahkan
- [ ] Sesi pelatihan/pendampingan admin & pengguna — tanggal: ______________
- [ ] Daftar kontak dukungan disepakati

## F. Batas garansi dan dukungan

- **Masa garansi:** 30 hari sejak tanggal serah terima, untuk perbaikan bug pada fitur yang tercantum di PRD.
- **Termasuk garansi:** bug fungsional (error 500, fitur tidak sesuai PRD), perbaikan konfigurasi bila server berubah.
- **Tidak termasuk garansi:** perubahan fitur/permintaan baru, masalah akibat server/domain milik klien (habis kuota, sertifikat, jaringan), perubahan oleh pihak lain, kelalaian backup di luar server, penyalahgunaan akun.
- **Dukungan setelah garansi:** berdasarkan kesepakatan terpisah (per jam / paket pemeliharaan bulanan).
- **SLA respon selama garansi:** 2 hari kerja (email/WhatsApp ke kontak penyedia).
- **Kontak dukungan:** ______________________

## Tanda tangan

- Klien: ______________________ (nama & jabatan) — tanggal: ______________
- Penyedia: ______________________ (nama) — tanggal: ______________
