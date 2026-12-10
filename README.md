# GRC Hub — Sistem Pelaporan

Prototype web **Laravel 13 + SQLite** untuk pelaporan risiko, insiden, dan masalah kepatuhan. Satu aplikasi memiliki dua workspace: **Employee** untuk membuat dan memantau laporan, serta **GRC Officer** untuk meninjau, menugaskan penanganan, dan menyelesaikannya.

Data tersimpan di database server berbentuk **satu file SQLite**. **Paket Windows menyertakan dependensi Laravel (`vendor/`), database contoh, dan lampiran. Launcher mengunduh PHP sekali pada penggunaan pertama dan menyimpannya di folder proyek.** Tampilan Blade langsung berjalan tanpa proses build frontend.

## Jalankan aplikasi

### Cara A — Windows portable: klik launcher

Ditujukan untuk **Windows 10/11 x64**. Tidak perlu memasang PHP global, Docker, Composer, atau Node.js untuk menjalankan demo. **Penggunaan pertama memerlukan internet untuk mengunduh runtime PHP sekitar 9,8 MB** langsung dari penyedia. Launcher memeriksa SHA-256 arsip dan executable sebelum memakainya. Setelah berhasil, runtime dipakai kembali dari `runtime/php/`; startup berikutnya dapat berjalan offline.

1. Ekstrak **seluruh ZIP** ke **folder baru**, misalnya `GRCHub-Windows`. Simpan folder versi sebelumnya jika masih ada data yang ingin dipertahankan.
2. Buka folder yang langsung berisi `start-windows.bat`, `setup.php`, `artisan`, `vendor/`, dan `runtime/`. Nama folder bebas; tidak harus memiliki subfolder bernama `grc-hub-laravel`.
3. Klik dua kali **`start-windows.bat`**. Pada penggunaan pertama, tunggu unduhan dan pemeriksaan runtime selesai.
4. Buka **http://127.0.0.1:8000** ketika terminal menampilkan server siap. Biarkan terminal terbuka; tekan **Ctrl+C** untuk berhenti.

Jika ingin menjalankan dari PowerShell, buka PowerShell pada folder tersebut, lalu:

```powershell
.\start-windows.bat
```

Awalan `.\` menjalankan launcher yang ada di folder saat ini. Launcher menyiapkan lalu memakai PHP dalam `runtime/php/`, sehingga tidak memerlukan perubahan PATH Windows. Konfigurasi PHP yang sama dipakai oleh proses setup dan server.

Untuk memastikan foldernya benar:

```powershell
Test-Path .\start-windows.bat
Test-Path .\setup.php
```

Keduanya harus menghasilkan `True`. `runtime/php/php.exe` baru tersedia setelah unduhan pertama berhasil. Jika port 8000 sedang dipakai:

```powershell
.\start-windows.bat --port=8080
```

Lalu buka **http://127.0.0.1:8080**. Panduan singkat berbahasa Inggris ada di **`START-HERE-WINDOWS.md`**.

### Cara B — PHP sudah tersedia, termasuk macOS/Linux

Gunakan cara ini jika menjalankan source dengan PHP milik sendiri. Runtime Windows yang diunduh launcher tidak digunakan pada macOS/Linux.

Dari folder yang berisi `artisan` dan `setup.php`, jalankan:

```sh
php setup.php --serve
```

Buka **http://127.0.0.1:8000**. Pada macOS/Linux, `sh start.sh` juga menjalankan launcher yang sama.

Runtime yang diperlukan adalah **PHP 8.3 atau lebih baru**. Launcher memeriksa ekstensi `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `mbstring`, `openssl`, `pdo`, `pdo_sqlite`, `session`, `tokenizer`, dan `xml`. Jika ada yang kurang, pesan error menunjukkan ekstensi serta konfigurasi PHP CLI yang perlu diperiksa.

**Composer tidak diperlukan untuk menjalankan paket lengkap yang memiliki `vendor/`.** Pada salinan source tanpa folder tersebut, launcher mencoba memakai Composer yang sudah terpasang. Instalasi dependensi pertama membutuhkan internet.

Gunakan `php setup.php --serve --port=8080` untuk port lain, atau `php setup.php --help` untuk melihat opsi.

### Cara C — Docker, opsional

Jika sudah memiliki Docker dengan Docker Compose, dari folder proyek:

```sh
docker compose up --build
```

Buka **http://127.0.0.1:8000** setelah log menampilkan server siap. Build pertama membutuhkan internet untuk mengunduh image PHP dan dependensi. Selanjutnya image dapat digunakan kembali.

Untuk menjalankan di belakang layar:

```sh
docker compose up -d --build
```

Untuk menghentikan:

```sh
docker compose down
```

Database, lampiran, session, dan `.env` tersimpan dalam named volume `grc-data` yang dipasang pada `/var/lib/grc` di container. Data tetap tersedia setelah `down`, restart, atau rebuild. **Jangan gunakan `docker compose down -v` kecuali ingin menghapus seluruh data demo yang tersimpan.** Docker Compose biasanya memberi awalan nama folder proyek pada nama volume fisiknya.

## Akun demo

| Workspace | Email | Password |
| --- | --- | --- |
| Employee | `andi@grchub.test` | `GrcDemo!2026` |
| GRC Officer | `nadia@grchub.test` | `GrcDemo!2026` |

Data awal berisi **14 laporan**, termasuk **6 laporan milik Andi**, serta **4 dokumen kebijakan**. Seluruh nama, laporan, dan lampiran contoh adalah data ilustrasi.

Untuk mencoba kedua role bersamaan, login Employee di browser biasa dan GRC Officer di jendela incognito atau browser berbeda. Tab biasa pada browser yang sama berbagi session login.

Kedua role yang terhubung ke **server yang sama** memakai database yang sama. Laporan baru dari Employee akan terlihat oleh GRC Officer setelah halaman dimuat ulang. Jika ZIP dijalankan terpisah di dua komputer, setiap instalasi memiliki database sendiri.

## Skenario demo yang disarankan

1. Login sebagai **Andi**. Buka daftar laporan untuk melihat riwayat dan status laporan miliknya.
2. Buat laporan baru: isi judul, kategori, tanggal kejadian, uraian, dan lampiran bila diperlukan. Kirim laporan.
3. Buka jendela incognito, login sebagai **Nadia**. Temukan laporan baru pada workspace GRC.
4. Tinjau detail laporan, tetapkan penanganan, perbarui status, dan tambahkan komentar. Catatan internal tersedia untuk tim GRC.
5. Kembali ke browser Andi dan muat ulang detail laporan. Perubahan status serta komentar yang ditujukan kepada pelapor akan terlihat.
6. Tinjau riwayat aktivitas, referensi kebijakan, dan ringkasan pelaporan untuk bahan presentasi.

## Yang tersedia

| Employee Portal | GRC Management Portal |
| --- | --- |
| Ringkasan laporan pribadi | Ringkasan seluruh laporan |
| Form laporan dengan validasi | Pencarian dan filter laporan |
| Pengiriman dan pelacakan laporan | Triage, prioritas, penugasan, dan perubahan status |
| Pelacakan status dan komentar | Komentar untuk pelapor dan catatan internal |
| Lampiran pada laporan | Peninjauan lampiran dengan pemeriksaan akses |
| Referensi kebijakan dan acknowledgment | Riwayat aktivitas, ekspor, dan tindak lanjut |

Login, session, pemeriksaan role, kepemilikan laporan, dan penyimpanan lampiran ditangani Laravel di server. Mengganti URL tidak memberi Employee akses ke laporan orang lain atau tindakan khusus Officer.

Fokus aplikasi adalah **sistem pelaporan GRC**. Dokumen kebijakan menjadi referensi dan dapat diakui telah dibaca; aplikasi ini belum memiliki editor kebijakan atau workflow approval kebijakan. Nilai ringkasan mengikuti data laporan yang tersimpan.

## Apa yang dilakukan launcher?

`setup.php` menyiapkan kebutuhan lokal dengan urutan berikut:

1. Memeriksa versi PHP dan ekstensi yang diperlukan.
2. Membuat folder runtime serta menyalin `.env.example` menjadi `.env` jika belum ada.
3. Memakai `vendor/` yang tersedia, atau memasang dependensi menggunakan Composer jika diperlukan.
4. Membuat file SQLite jika belum ada, serta membuat `APP_KEY` hanya jika belum diisi.
5. Menjalankan migration serta seeder demo saat `GRC_DEMO=true`, dengan mempertahankan data yang sudah ada.
6. Menjalankan server lokal jika opsi `--serve` diberikan.

Menjalankan launcher kembali **tidak mereset laporan, akun, lampiran, atau konfigurasi yang sudah ada**. Server default hanya mendengarkan di `127.0.0.1`, sehingga cocok untuk demo pada komputer sendiri.

## Data dan backup

Untuk instalasi native:

| Lokasi | Isi |
| --- | --- |
| `database/database.sqlite` | User, laporan, status, komentar, kebijakan, dan riwayat |
| `storage/app/private/` | Lampiran yang tidak dibuka sebagai file publik |
| `.env` | Konfigurasi lokal dan application key |
| `storage/logs/laravel.log` | Log aplikasi untuk diagnosis error |

Untuk backup lengkap native, hentikan server sementara lalu salin **database SQLite, folder `storage/app/private/`, dan `.env`** bersama-sama. File ekspor data di aplikasi berguna untuk pelaporan; file ekspor bukan pengganti seluruh database dan berkas lampiran. Aplikasi tidak menyediakan restore JSON melalui browser.

Pada Docker, ketiga komponen tersebut ada di `/var/lib/grc` dalam volume persisten. Database native dan database Docker merupakan penyimpanan terpisah; pertama kali volume dibuat, Docker memakai salinan database demo dari paket.

Jika ingin mengembalikan isi ke data contoh, jalankan perintah berikut dan baca konfirmasi penghapusan sebelum menyetujuinya:

```sh
php artisan grc:reset-demo
```

Untuk Docker:

```sh
docker compose exec app php artisan grc:reset-demo
```

Reset adalah tindakan eksplisit dan tidak dijalankan saat aplikasi mulai.

## Struktur proyek untuk dipelajari

| Folder/file | Peran |
| --- | --- |
| `routes/web.php` | URL dan route aplikasi |
| `app/Http/Controllers/` | Penanganan request dan alur fitur |
| `app/Models/` | Model data dan relasinya |
| `app/Support/Grc.php` | Role, visibilitas, serta kosakata status dan kategori |
| `app/Services/` | Aturan proses bersama |
| `resources/views/` | Halaman dan komponen Blade |
| `public/` | CSS, JavaScript, dan aset tampilan |
| `database/migrations/` | Struktur tabel SQLite |
| `database/seeders/` | Data contoh awal |
| `tests/` | Pengujian aplikasi |
| `setup.php` | Bootstrap lokal dan launcher |

Tampilan bisa diubah melalui Blade, CSS, dan JavaScript biasa. Tidak ada perintah `npm install` atau `npm run build` untuk menjalankan proyek ini.

### Perintah pengembangan

Dependensi pengujian juga sudah ada dalam ZIP lengkap. Dengan PHP yang tersedia di terminal, test dapat dijalankan:

```sh
php artisan test
```

Pada salinan source tanpa `vendor/`, jalankan `composer install` lebih dahulu untuk memasang dependensi development.

Untuk memasang dependensi runtime saja pada salinan source yang belum memiliki `vendor/`:

```sh
composer install --no-dev --prefer-dist
php setup.php --serve
```

Migration baru dapat dibuat dan dijalankan menggunakan perintah Laravel standar. Seeder awal dirancang agar pemanggilan berulang tidak menggandakan data contoh atau menimpa laporan yang sudah dikerjakan.

## Jika aplikasi belum terbuka

| Gejala | Langkah |
| --- | --- |
| `php` atau `docker` tidak dikenali pada Windows | Jalankan `.\start-windows.bat`; launcher menyiapkan PHP lokal secara otomatis. |
| Unduhan PHP pertama gagal | Periksa koneksi internet dan pesan terminal, lalu jalankan launcher kembali. Runtime diambil dari `dl.static-php.dev`. |
| Konfigurasi portable hilang | Ekstrak seluruh ZIP ke folder baru; `runtime/php/php.ini` harus tersedia sebelum startup. `php.exe` dibuat setelah unduhan berhasil. |
| Ekstensi SQLite tidak tersedia pada PHP milik sendiri | Aktifkan `pdo_sqlite` pada PHP CLI yang ditunjukkan `php --ini`. |
| `vendor/autoload.php` tidak ditemukan | Ekstrak ZIP lengkap, atau jalankan `composer install --no-dev`. |
| Port sudah terpakai | Windows portable: `.\start-windows.bat --port=8080`. PHP sendiri: `php setup.php --serve --port=8080`. Untuk Docker ubah sisi kiri port pada `compose.yaml`. |
| Folder/database tidak dapat ditulis | Pindahkan proyek ke folder milik pengguna, lalu periksa izin `storage/`, `bootstrap/cache/`, dan `database/`. |
| Halaman error | Baca output terminal dan `storage/logs/laravel.log`; sesudah perubahan `.env`, jalankan ulang launcher. |

Untuk demo pada jaringan lokal, launcher menerima `--host=0.0.0.0`. Gunakan alamat IP komputer server dari perangkat lain dan izinkan port hanya pada jaringan yang memang dipakai untuk demo. Akun contoh sudah diketahui bersama; gunakan data ilustrasi untuk demonstrasi ini.

## Pemeriksaan yang sudah dijalankan

- **25 automated tests / 271 assertions lulus**, mencakup autentikasi, hak akses, workflow, lampiran privat, ekspor, dan rendering halaman.

Launcher native diperiksa memakai **PHP 8.4.1**: setup pertama berhasil, kemudian dua kali setup ulang pada salinan database mempertahankan perubahan laporan, password akun, jumlah data, dan application key. Lokasi database yang mengandung spasi juga berhasil digunakan.

Alur server HTTP diperiksa melalui **30 pemeriksaan** dengan dua session terpisah dan salinan database: login, penolakan request tanpa CSRF, dashboard, pembuatan laporan teks, pembaruan status oleh Officer, kerahasiaan catatan internal, pemuatan aset, dan logout. Database contoh asli tetap utuh. Pemeriksaan ini tidak melakukan upload lampiran.

Sintaks PHP dan shell launcher diperiksa. Build/run Docker, eksekusi launcher Windows, serta pemeriksaan visual desktop/mobile dengan browser belum dijalankan di lingkungan pengembangan ini. Rendering seluruh halaman dan alur HTTP telah diperiksa seperti di atas.

## Asal runtime Windows

Runtime yang diunduh pada startup pertama adalah **PHP 8.4.28 x64, build StaticPHP `spc-max`**. Ini merupakan build pihak ketiga dari PHP, bukan binary Windows yang diterbitkan langsung oleh php.net. PHP dan ekstensi yang dibutuhkan dikemas dalam executable tersebut; launcher memakai konfigurasi lokal dalam `runtime/php/`.

- [Dokumentasi prebuilt StaticPHP](https://static-php.dev/en/guide/prebuilt-binaries.html)
- [Arsip runtime yang digunakan](https://dl.static-php.dev/v3/php-bin/spc-max/php-8.4.28-cli-win.zip)
- [Metadata versi dari penyedia](https://dl.static-php.dev/v3/php-bin/spc-max/version_84.json)

SHA-256 arsip runtime:

```text
5c081e7fc45c5f882c975687dc6ff6a9c3040b479d412d82db7cf91e2047c090
```

Rincian binary dan sumber unduhan dicatat di `runtime/php/runtime-manifest.json`. Executable diambil langsung dari arsip penyedia saat pengguna menjalankan launcher; executable tersebut tidak disertakan dalam ZIP aplikasi. Target paket ini adalah Windows 10/11 x64; paket ini tidak diklaim sebagai build native Windows ARM.

## Referensi framework

- [Dokumentasi Laravel 13](https://laravel.com/docs/13.x)
- [Instalasi Laravel dan SQLite](https://laravel.com/docs/13.x/installation)
- [Laravel Herd](https://herd.laravel.com)
- [Composer](https://getcomposer.org)
- [Docker Compose](https://docs.docker.com/compose/)

