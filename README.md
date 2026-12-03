# HargaTani

Fondasi proyek UAS HargaTani berdasarkan langkah 2 pada [PRD](PRD.md). Menggunakan Laravel 13, Livewire 4, Blade, Tailwind CSS, dan MySQL dalam satu aplikasi.

## Status implementasi

- Starter kit Livewire resmi, login/logout, registrasi, pengaturan profil dan kata sandi.
- Registrasi hanya menerima `petani` atau `pembeli`; `admin` dibuat melalui seeder.
- Enum peran, migration peran/status aktif, middleware akses peran dan akun aktif, serta UserPolicy untuk akses profil.
- Dashboard masing-masing peran, pantauan 12 varian komoditas pertanian, grafik historis, dan perbandingan empat wilayah pantauan Bali menggunakan data PIHPS dari MySQL.
- Kalkulator usaha tani mendukung rincian biaya, susut, rendemen gabah, markup, harga jual pilihan, titik impas, serta simulasi perubahan harga/biaya/hasil. Favorit dan riwayat akun mendukung penyimpanan serta ekspor CSV.
- AI Gemini mengikuti konteks harga, menjelaskan hasil hitung, menyusun skenario, dan mengusulkan isian yang diperiksa pengguna. Panduan fitur dan batasannya ada di [pemantauan dan kalkulator](docs/monitoring-calculator.md).
- Pembeli dapat memesan satu produk dari etalase dan melacaknya di **Pesanan Saya**. Petani menangani pesanan di **Pesanan Masuk**. Stok dialokasikan saat pesanan diterima.
- Session, cache, dan queue menggunakan database. Email lokal ditulis ke log; verifikasi email, 2FA, dan passkeys belum diaktifkan.
- Git sudah diinisialisasi sebelum pengerjaan ini. Tidak ada commit atau push otomatis.

## Kebutuhan lingkungan

Lingkungan yang dipakai saat implementasi: PHP 8.3.36, Composer 2.10.3, Node.js 24.19.0, MySQL 8.0.30, Laravel 13.42.0, dan Livewire 4.4.8. PHP harus memiliki ekstensi Laravel dan `pdo_mysql`. Versi paket dikunci melalui `composer.lock` dan `package-lock.json`; gunakan keduanya saat instalasi ulang.

Starter berasal dari `laravel/livewire-starter-kit`, commit `52bce9a263792421c6a44353efc6ba87130d5ec3`, lalu disesuaikan untuk HargaTani. Starter menggunakan Vite Plus (`vp`) sebagai tooling Vite.

## Setup di Laragon / Windows

1. Aktifkan MySQL pada Laragon dan buka terminal di root proyek.
2. Jalankan `composer install` dan `npm.cmd ci`.
3. Jika belum ada `.env`, salin `.env.example` menjadi `.env`. Jangan menimpa `.env` yang sudah berisi konfigurasi lokal.
4. Isi koneksi database, `ADMIN_EMAIL`, dan `ADMIN_PASSWORD` (minimal 12 karakter). Tidak ada password admin bawaan di repository.
5. Buat database melalui HeidiSQL atau MySQL:

```sql
CREATE DATABASE IF NOT EXISTS hargatani CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS hargatani_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

6. Jalankan perintah berikut untuk instalasi baru:

```powershell
php artisan key:generate
php artisan migrate --seed
npm.cmd run build
php artisan serve --host=127.0.0.1 --port=8000
```

Buka `http://127.0.0.1:8000`. Untuk pengembangan dengan pembaruan aset otomatis, jalankan `npm.cmd run dev` pada terminal kedua. Server PHP dan MySQL tetap harus berjalan.

Alternatif virtual host Laragon: arahkan document root `hargatani.test` ke direktori `public` proyek ini dan sesuaikan `APP_URL`. Folder proyek boleh tetap di `C:\1.UNUD\Semester 3\HargaTani`; tidak perlu dipindah ke `www`. Virtual host tidak otomatis dikonfigurasi oleh implementasi ini.

### Akun admin lokal

Pendaftaran email langsung menyimpan akun dan membuka dashboard tanpa kode verifikasi. Akun lama yang emailnya belum terverifikasi juga dapat masuk. Login Google tetap tersedia setelah kredensial OAuth diisi; ikuti [panduan login Google](docs/google-gmail-auth.md). Gmail/SMTP bukan syarat untuk mendaftar atau masuk.

Pada workspace ini database `hargatani` dan akun admin sudah dibuat. Email dan password acak admin disimpan pada `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` lokal. Baca file tersebut secara lokal untuk login; jangan memasukkannya ke Git atau membagikan isinya.

Untuk komputer baru, isi kredensial sendiri sebelum seeding. `php artisan db:seed --class=AdminSeeder` aman dijalankan ulang: tidak mereset password, mengaktifkan kembali akun, atau menaikkan akun publik yang kebetulan memakai email sama menjadi admin. Perubahan `.env` tidak mengubah password akun yang sudah ada; gunakan pengaturan kata sandi. Setelah mengubah konfigurasi, jalankan `php artisan config:clear`.

Peran memakai enum `App\Enums\Role` dan kolom enum MySQL, sehingga tidak membutuhkan tabel/seeder peran terpisah. Akun petani/pembeli dapat dibuat dari formulir registrasi.

## Sinkronisasi harga PIHPS

HargaTani mengambil **12 komoditas dan varian tanaman per kilogram**: enam beras, dua bawang, dan empat cabai. Daging, telur, dan gula tidak ditawarkan dalam pilihan aplikasi. Data lama tetap disimpan. Data berasal dari permintaan JSON yang dipakai [tabel PIHPS Bank Indonesia](https://www.bi.go.id/hargapangan/TabelHarga/PasarTradisionalDaerah), dengan cakupan pasar tradisional Bali. Endpoint ini tidak membutuhkan API key; [hafidznrg/PIHPS](https://github.com/hafidznrg/PIHPS/blob/main/docs/api-notes.md) mendokumentasikan endpoint internal yang sama, bukan layanan API key terpisah. Header `X-Requested-With` dan `Referer` mengikuti pembaca pada repositori tersebut. Minyak goreng belum dimasukkan karena [satuan PIHPS untuk minyak adalah liter](https://www.bi.go.id/hargapangan/Informasi/FAQ), sedangkan penyimpanan dan kalkulator aplikasi menggunakan kilogram. Nama sumber dicocokkan persis setelah spasi tepi dibuang; baris agregat tidak dianggap sebagai varian. Pembaca beranda dan `/harga` mengakses salinan lokal. Beranda dan dashboard tetap merangkum tiga pilihan utama, sementara `/harga`, kalkulator, dan filter katalog mengenali seluruh pilihan. Saat MySQL aktif, jalankan migrasi dan periksa hasil pengambilan.

Filter `/harga` menyediakan pencarian komoditas serta pilihan daerah dan periode dengan keyboard. Pilihan baru diterapkan setelah tombol **Terapkan filter** ditekan. Ketika JavaScript tidak tersedia, formulir tetap bekerja melalui pilihan bawaan browser.

```powershell
php artisan migrate
php artisan pihps:sync --from=2026-11-10 --to=2026-11-18 --dry-run
php artisan pihps:sync --from=2026-11-10 --to=2026-11-18
php artisan pihps:sync --daerah=denpasar --from=2026-11-10 --to=2026-11-18
```

Tanpa opsi tanggal, sinkronisasi mencakup sembilan hari kalender hingga hari ini di Bali. Opsi `--to` saja mengambil sembilan hari yang berakhir pada tanggal tersebut. Untuk pengisian awal, berikan rentang hingga 90 hari inklusif, misalnya `php artisan pihps:sync --from=2026-08-21 --to=2026-11-18`. Setiap permintaan mencakup maksimal tujuh hari untuk seluruh komoditas. Perintah memberi jeda satu detik antarpermintaan dan mencoba sekali lagi saat koneksi gagal atau server merespons 5xx.

Periksa jumlah pengamatan per komoditas di keluaran perintah. Tanggal kosong dilewati. Peringatan mencantumkan seri dan rentang yang tidak memiliki pengamatan. Jika semua kosong, format berubah, atau salah satu permintaan gagal, riwayat harga sebelumnya tetap tersedia. Grafik meneruskan harga terakhir pada tanggal tanpa pengamatan sebagai garis datar putus-putus. Titik dan tooltip membedakan pengamatan asli dari harga yang diteruskan. Tanggal sebelum pengamatan pertama tetap kosong karena harga sebelumnya belum diketahui. Tampilan ini tidak mengisi database, mengubah tabel riwayat, atau memasukkan nilai terusan ke statistik dan estimasi.

Tabel `price_sync_runs` menyimpan rentang, waktu, status, pesan, dan jumlah harga baru, berubah, atau tetap. Saat sumber mengoreksi harga, transaksi yang sama memperbarui `market_prices` dan menyimpan nilai lama serta baru di `market_price_revisions`. Mode `--dry-run` menampilkan pratinjau tanpa menulis ke MySQL. Penguncian berbasis berkas mencegah dua impor berjalan bersamaan di instalasi Laragon yang sama.

Opsi `--daerah` menerima `bali` (default), `denpasar`, `singaraja`, `badung`, atau `tabanan`. Scheduler mengimpor setiap daerah dengan proses audit tersendiri. Di halaman `/harga`, pilihan daerah berlaku untuk harga terakhir, grafik, estimasi, dan ringkasan tren.

### Jadwal di Windows

Jadwal Laravel berjalan Senin–Jumat pukul **12.00 WITA** untuk semua wilayah. Pukul **14.00 dan 16.00 WITA**, Laravel memeriksa lagi harga hari itu. Wilayah yang belum memiliki harga untuk semua komoditas dan varian disinkronkan ulang.

Dari PowerShell di root proyek dengan PHP Laragon pada PATH, jalankan:

```powershell
.\scripts\install-scheduler.ps1
php artisan schedule:list --timezone=Asia/Makassar
Get-ScheduledTaskInfo -TaskName 'HargaTani - Laravel Scheduler'
```

Task Scheduler menjalankan `artisan schedule:run` setiap menit melalui `php-win.exe` di direktori proyek agar jendela konsol tidak muncul. Jalankan kembali skrip pemasangan untuk memperbarui tugas HargaTani yang masih memakai `php.exe`. Akun Windows perlu dalam keadaan login, komputer terjaga, dan MySQL aktif pada waktunya. Jika jadwal terlewat, jalankan `php artisan pihps:sync` untuk menyusul. Hasil proses impor tersedia di `price_sync_runs` dan log Laravel. Untuk menjeda tugas Windows gunakan `Disable-ScheduledTask -TaskName 'HargaTani - Laravel Scheduler'`.

## Pengujian

`phpunit.xml` memaksa koneksi MySQL dengan nama database **hargatani_testing**, terpisah dari data aplikasi. Suite memakai RefreshDatabase dan dapat menghapus tabel pada database pengujian; jangan mengarahkannya ke database berisi data penting. Host dan kredensial mengikuti konfigurasi DB lokal.

```powershell
php artisan config:clear
php artisan test
php vendor/bin/phpstan analyse --no-progress
php vendor/bin/pint --test
npm.cmd run build
composer validate --no-check-publish
```

Build aset diperlukan sebelum pengujian render halaman. Suite mencakup autentikasi bawaan, pengaturan profil, semua pasangan akses dashboard tiga peran, registrasi admin ilegal, akun nonaktif, kebijakan profil, dan idempotensi seeder.

## Struktur fondasi

- `app/Enums/Role.php`: tiga peran yang didukung.
- `app/Actions/Fortify/CreateNewUser.php`: validasi pendaftaran publik.
- `app/Http/Middleware`: pembatasan peran dan pemutusan sesi akun nonaktif pada permintaan berikutnya.
- `app/Policies/UserPolicy.php`: akses profil sendiri dan batas akses admin.
- `database/migrations`: users, session, cache, jobs, serta peran/status aktif.
- `database/seeders/AdminSeeder.php`: pembuatan admin dari konfigurasi lokal.
- `routes/web.php`: beranda dan dashboard per peran.
- `tests/Feature/FoundationTest.php`: pengujian fondasi akses.

Panel moderasi/nonaktifkan akun belum tersedia. Fondasi sudah menolak login dan sesi akun dengan `is_active=false`.

## Chatbot Harga Pasar

1. Jalankan `php artisan migrate`.
2. Isi `GEMINI_API_KEY` dan `GEMINI_MODEL` di `.env` lokal. Gunakan ID model Gemini yang mendukung `generateContent` dan keluaran JSON terstruktur di akun Anda. Jalankan `php artisan config:clear` setelah mengubah konfigurasi. [Referensi Gemini](https://aistudio.google.com/api-reference/generate-content)
3. Jalankan `npm.cmd run build` atau `npm.cmd run dev`. Buka **Beranda** dan cari **Tanya Harga Pasar** di bawah kartu harga. Chatbot bisa dipakai tanpa masuk. Coba **Komoditas termahal** atau ketik “Harga tertinggi cabai rawit merah dalam 14, 30, dan 90 hari?”. Jika komoditas atau waktu tidak disebut, chatbot memakai semua komoditas atau 14 hari sebagai nilai awal.

Pilihan komoditas dan periode yang disebut dalam pertanyaan diutamakan. Coba juga “Harga cabai rawit tanggal 20 November 2026?” untuk mencari satu tanggal pengamatan. Jika pertanyaan tidak menyebut tahun, chatbot memakai tahun berjalan dalam WITA. Laravel membandingkan komoditas PIHPS yang tersedia berdasarkan harga ekstrem per kg yang tercatat, serta menyertakan tanggal, periode, dan sumber. Harga terakhir, tertinggi, dan terendah bisa ditampilkan dengan satu pengamatan. Ringkasan dan perubahan perlu minimal dua pengamatan. Percakapan hanya ada di halaman yang sedang dibuka.

Batas permintaan adalah 10 kali per menit per akun. Statistik dan grafik tetap tersedia saat Gemini gagal atau konfigurasi belum diisi. Tes memakai respons Gemini palsu yang dapat dijalankan tanpa API key.
