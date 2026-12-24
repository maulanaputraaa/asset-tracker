# Arsitektur Mobile (Flutter)

Feature-first. `lib/main.dart` hanya wiring. Setiap fitur punya satu pintu publik (`<fitur>/<fitur>.dart`).

## Peta folder

```
lib/
  main.dart                 # wiring saja: prefs, restore sesi, attachPrefs, syncPending, runApp
  app/
    app.dart                # AetsApp: MaterialApp, home login/aset, persist sesi saat auth berubah
    theme.dart              # ThemeData aplikasi
  core/                     # dipakai semua fitur, tidak boleh impor fitur/app
    api_client.dart         # ApiClient: transport HTTP + seluruh endpoint API
    offline_queue.dart      # antrean POST offline di SharedPreferences
    session_store.dart      # simpan/pulihkan/hapus sesi login
    constants.dart          # base URL, kunci prefs, pesan offline
    errors.dart             # ApiException, apiErrorMessage, networkErrorMessage
    qr.dart                 # qrPayloadFrom, assetUuidFrom (format payload QR)
    platform.dart           # cameraSupported
  features/
    auth/    auth.dart, login_page.dart
    assets/  assets.dart, assets_page.dart, asset_detail_page.dart   # daftar + detail + lapor kerusakan
    opname/  opname.dart, opname_list_page.dart, opname_detail_page.dart
    scan/    scan.dart, scan_page.dart, scan_uuid_page.dart, manual_lookup.dart, qr_camera_view.dart
    transfer/ transfer.dart, transfer_page.dart   # ajukan transfer dari detail aset
    approvals/ approval_inbox_page.dart, approvals.dart  # inbox approval + Setujui/Tolak (admin/teknisi)
    notifications/ push_service.dart, notifications.dart  # FCM via FID (Firebase Installation ID): daftar sesudah login, notif lokal foreground, buka inbox approval saat diketuk, hapus saat logout
  shared/
    widgets/error_view.dart # dipakai >=2 fitur (assets, opname)
    models/asset.dart       # pembungkus objek aset API (assets, opname); raw tetap bisa diakses
```

## Aturan dependensi

- `main.dart` → `app/`, `core/`.
- `app/` → `core/`, `features/*/<fitur>.dart`, `shared/`.
- `features/<A>/` → `core/`, `shared/`, folder sendiri (`<A>/...`), dan **hanya pintu publik** fitur lain: `features/<B>/<B>.dart`.
- Dilarang impor file internal fitur lain (`features/B/xxx_page.dart`). Tidak ada impor melingkar; verifikasi dengan grep:
  ```powershell
  Select-String -Path lib\features\*\*.dart -Pattern "features/|\.\./[a-z_]+/[a-z_]+\.dart"
  ```
- `core/` dan `shared/` tidak boleh impor `features/` atau `app/`.
- Fitur tidak saling panggil halaman; navigasi lewat fungsi front door (mis. `scanAssetQr`, `scanAssetUuid`, `lookupAssetByCode` mengembalikan id/UUID) atau `OpnameListPage` untuk daftar opname.

## Batas ukuran

Satu file ≤ 300 baris, satu tanggung jawab. `main.dart` ≤ 50 baris. File terbesar saat ini: `opname_detail_page.dart` (197) dan `assets_page.dart` (181).

## Catatan

- `shared/models/asset.dart` membungkus objek aset dari API tanpa mengubah format API; field mentah tetap tersedia lewat `Asset.raw` untuk halaman detail. Model lain (opname dll) tetap di fiturnya sampai dipakai 2+ fitur.
- Cek struktur: `python "$env:LOCALAPPDATA\hermes\skills\project-architecture\scripts\arch_check.py" mobile` (0 errors, 0 warnings).
- Widget yang hanya dipakai satu fitur tidak masuk `shared/` (mis. `QrCameraView` di `features/scan/`).
- Kontrak API & nama key SharedPreferences (`aets_token`, `aets_user_name`, `aets_user_role`, `aets_outbox`) tidak berubah.
