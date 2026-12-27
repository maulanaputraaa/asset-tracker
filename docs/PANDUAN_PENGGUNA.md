# Panduan Pengguna AETS

Panduan harian untuk teknisi dan karyawan klien.

## 1. Masuk

Buka `https://<domain-klien>/login` (aplikasi mobile: isi alamat server dan login). Minta akun ke admin bila belum punya.

## 2. Aset

- **Aset** — cari nama/kode, filter status, kategori, site; tombol **Tambah Aset** (admin), **Ekspor PDF** dan **Ekspor Excel**.
- Klik baris aset untuk detail: spesifikasi, riwayat status & lokasi, biaya, work order.
- **Generate QR** membuat kode QR per aset, **Cetak Label** mengunduh PDF label QR untuk ditempel.
- **Check-out** / **Check-in** mencatat aset keluar/masuk pemakaian.
- Status aset: `Registered`, `Available`, `In Use`, `In Transit`, `Under Maintenance`, `Damaged`, `Lost`, `Disposed`.

## 3. Scan QR (web: menu Scan QR; mobile: tombol Scan)

Arahkan kamera ke label QR. Bila label tidak ada, ketik kode aset manual.
Di mobile, pemindaian yang gagal karena sinyal disimpan di antrean offline dan dikirim otomatis setelah online.

## 4. Mengajukan transfer

1. Web: menu **Transfer** → **Buat Draft**, pilih aset & site asal, site tujuan **Gudang Cabang**, (opsional) lokasi tujuan. Mobile: buka detail aset → **Ajukan transfer**.
2. Tunggu **Approval** — persetujuan mengikuti workflow multi-level organisasi.
3. Setelah disetujui: **Dispatch** (aset berstatus `In Transit`) → **Receive** di site tujuan (aset pindah site, status `Available`).

## 5. Work order (admin/teknisi)

- Buat work order (Preventive/Corrective/Inspection); **Assign** ke teknisi, lalu **Mulai** → status aset `Under Maintenance`.
- Selesaikan (**Selesai**) → status aset kembali `Available`.
- Work order dapat dibuat dari laporan kerusakan (**Triage**).

## 6. Laporan kerusakan

- **Laporan Kerusakan** → buat laporan dengan foto dan deskripsi (web/mobile).
- Admin/teknisi menekan **Triage → Work Order**: status jadi Triage, work order Corrective dibuat dan teknisi ditugaskan.

## 7. Approval (admin/teknisi)

Menu **Approval** berisi pengajuan yang menunggu Anda. Pilih **Setujui**, **Tolak**, atau **Minta Perubahan** + komentar. Anda tidak dapat menyetujui pengajuan sendiri.

## 8. Stock opname

Buat sesi per site (**Mulai Opname**), pindai aset yang ada, sistem membandingkan dengan data tercatat, lalu **Finalisasi**.

## 9. Notifikasi

- Notifikasi real-time tampil di web saat pengajuan/persetujuan baru masuk.
- Di mobile, notifikasi push membuka halaman Persetujuan saat diketuk.

## 10. Bila terjadi masalah

1. Muat ulang halaman / cek koneksi internet.
2. Hubungi admin internal lembaga Anda; bila menyangkut server, admin klien menghubungi penyedia sesuai batas garansi (lihat `docs/SERAH_TERIMA.md`).
