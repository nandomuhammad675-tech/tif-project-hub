Folder Unduhan APK TIF Hub Mobile
==================================

Cara mempublikasikan APK agar langsung bisa diunduh mahasiswa dari Website & Auto-Update Aplikasi:
1. Build APK rilis Flutter:
   flutter build apk --release --dart-define=API_BASE_URL=https://domain-website-kamu.com/api.php
2. Salin file `build/app/outputs/flutter-apk/app-release.apk` ke folder ini dan beri nama, misalnya:
   tif-hub-v1.0.0.apk
3. Perbarui `storage/app_release.json`:
   - latest_version : "1.0.0"
   - latest_build   : 1
   - download_url   : "/downloads/tif-hub-v1.0.0.apk"
   - release_notes  : "Catatan pembaruan versi ini."

Tombol Unduh Aplikasi di Website (Beranda & Login) otomatis aktif begitu file `.apk` ada di folder ini.
