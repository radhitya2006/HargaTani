# HargaTani

Koneksi HTTPS Laravel dapat memakai CA bundle tepercaya melalui `HTTP_CA_BUNDLE` di `.env` (path absolut berkas PEM). Jika kosong, aplikasi memakai pengaturan verifikasi bawaan. Konfigurasi ini berlaku untuk PIHPS, berita, Gemini, dan layanan lain yang memakai HTTP client Laravel; verifikasi TLS tetap diaktifkan. CA bundle lokal tidak ikut disimpan di Git.

## Data demo lokal

Setelah MySQL aktif dan kredensial `ADMIN_*`, `PETANI_*`, serta `PEMBELI_*` di `.env` terisi:

```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed --class=LocalDemoSeeder
```

Seeder hanya berjalan pada `APP_ENV=local`: 12 produk dari dua petani, 36 pesanan dengan seluruh status dan riwayat, dua lahan dengan observasi sintetis, jurnal, tindakan, contoh rekomendasi non-AI, serta tiga riwayat kalkulator. Data diberi penanda `[DEMO]`; foto menggunakan ilustrasi aplikasi. Akun utama mengikuti `.env`. Menjalankan ulang tidak menimpa data atau password yang sudah ada. Jangan menjalankan `migrate:fresh` untuk memasang data demo.

Harga, berita, cuaca nyata dan jawaban Gemini tidak dipalsukan. Isi data sumber asli dengan `php artisan pihps:sync` dan `php artisan news:sync` saat internet tersedia. Untuk perbandingan wilayah, jalankan juga `php artisan pihps:sync --daerah=tabanan`, `--daerah=badung`, `--daerah=denpasar`, dan `--daerah=singaraja`. Cuaca dapat diperbarui dari detail lahan. Jawaban AI tetap memerlukan API key. Seeder melengkapi pesanan selesai dengan ulasan berlabel [DEMO]. Jawaban Gemini tetap dibuat hanya saat diminta pengguna.

Fondasi proyek UAS HargaTani berdasarkan langkah 2 pada [PRD](PRD.md). Menggunakan Laravel 13, Livewire 4, Blade, Tailwind CSS, dan MySQL dalam satu aplikasi.

## Status implementasi

- Starter kit Livewire resmi, login/logout, registrasi, pengaturan profil dan kata sandi.
- Registrasi hanya menerima `petani` atau `pembeli`; `admin` dibuat melalui seeder.
- Enum peran, migration peran/status aktif, middleware akses peran dan akun aktif, serta UserPolicy untuk akses profil.
- Dashboard masing-masing peran, pantauan 12 varian komoditas pertanian, grafik historis, dan perbandingan empat wilayah pantauan Bali menggunakan data PIHPS dari MySQL.
- Kalkulator usaha tani mendukung rincian biaya, susut, rendemen gabah, markup, harga jual pilihan, titik impas, serta simulasi perubahan harga/biaya/hasil. Favorit dan riwayat akun mendukung penyimpanan serta ekspor CSV.
- AI Gemini mengikuti konteks harga, menjelaskan hasil hitung, menyusun skenario, dan mengusulkan isian yang diperiksa pengguna. Panduan fitur dan batasannya ada di [pemantauan dan kalkulator](docs/monitoring-calculator.md).
- Pembeli dapat memesan satu produk dari etalase dan melacaknya di **Pesanan Saya**. Petani menangani pesanan di **Pesanan Masuk**. Stok dialokasikan saat pesanan diterima.
- Pembeli dapat memberi satu rating dan ulasan untuk setiap pesanan selesai melalui **Pesanan Saya**. Ulasan juga tampil di **Detail Hasil Panen** tanpa identitas pembeli atau tautan pesanan. Lihat [panduan ulasan terverifikasi](docs/order-reviews.md).
- Petani melihat rating dan ulasan per produk melalui **Lihat Performa → Ulasan pembeli**, serta meminta rangkuman Gemini dengan bukti pesanan. `php artisan db:seed --class=LocalReviewSeeder` melengkapi pesanan demo selesai dengan ulasan `[DEMO]` yang beragam. Contoh bawaan dapat diperbarui; ulasan manual tetap utuh.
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

## Memetakan lahan

Alur baru terdiri dari **lokasi dan batas → informasi tanaman → periksa dan simpan**. Pencarian desa/koordinat, perbaikan titik batas, jurnal foto/biaya, daftar tindakan AI, dan pengiriman rincian biaya ke kalkulator dijelaskan pada [panduan Pantau Lahan](docs/field-workflow.md).

Pada **Pantau Lahan → Tambah Lahan**, gunakan **Gunakan lokasi saya** jika sedang berada di lahan, lalu izinkan akses lokasi browser. Peta mendekat ke perkiraan posisi perangkat dan menampilkan perkiraan akurasi. Jika izin sudah diberikan, formulir lahan baru memusatkan peta secara otomatis; formulir edit mempertahankan tampilan batas yang sudah tersimpan. Pergeseran peta atau penandaan titik saat menunggu lokasi tetap dihormati.

Lokasi perangkat tidak otomatis menjadi batas lahan. Tandai minimal tiga sudut, periksa luasnya, lalu simpan. Lokasi kurang akurat, izin ditolak, atau pencarian gagal tetap memungkinkan penggeseran dan penandaan manual. GPS ponsel dapat membantu saat posisi laptop terlalu kasar. Akses lokasi memerlukan HTTPS pada hosting atau alamat localhost saat pengembangan; fitur memakai kemampuan browser tanpa API key tambahan. Titik perangkat tidak disimpan sebagai data lahan secara otomatis.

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

## Profil tim dan animasi beranda

Beranda memakai GSAP dan ScrollTrigger, yang dimuat hanya di beranda. Gulir tetap menggunakan perilaku browser. Preferensi pengurangan gerakan menampilkan profil secara statis dan mempertahankan penanda anggota aktif. Empat anggota diperkenalkan bergantian di bagian **Tim HargaTani**, tepat sebelum footer.

Masuk sebagai admin, lalu buka **Anggota Tim** pada navigasi atau `/admin/tim`. Isi nama, NIM (disimpan sebagai teks agar nol awal tetap ada), dan peran untuk masing-masing anggota 1–4. Foto opsional menerima JPG, PNG, atau WebP maksimal 5 MB dan 6.000 piksel per sisi; gunakan foto tegak. Pratinjau muncul setelah berkas dipilih. **Simpan anggota** langsung memperbarui profil publik. Foto dapat diganti atau dihapus, dan **Kosongkan profil** menghapus profil beserta berkasnya. Slot kosong ditandai dengan jelas di beranda. Seluruh identitas dan foto yang diisi akan dapat dilihat pengunjung.

Pada instalasi lain, jalankan `php artisan migrate` dan `npm install` lalu `npm run build` untuk menyiapkan tabel `team_members` dan pustaka animasi. Tidak memerlukan API key maupun tautan direktori storage; foto disajikan melalui endpoint publik khusus. Perubahan hanya dapat dilakukan akun admin yang aktif.

Empat profil tim dan foto yang telah diisi ikut tersimpan pada `resources/data/team.json` serta `public/images/team/`. Migrasi `2026_12_04_020000_import_bundled_team_profiles` mengimpor slot yang belum ada ketika teman clone atau pindah branch lalu menjalankan `php artisan migrate`. Profil lokal yang sudah diedit tidak ditimpa. Untuk profil dengan NIM sama yang menunjuk unggahan privat yang tidak ada di komputer tersebut, foto paket digunakan; foto yang sengaja dikosongkan tetap kosong. Impor dapat diulang dengan `php artisan db:seed --class=TeamMemberSeeder` tanpa membutuhkan kredensial admin seeder. Mengubah profil melalui admin setelah ini mengubah database lokal; perbarui berkas profil dan foto paket lalu commit ulang jika perubahan berikutnya juga harus dibagikan lewat Git.

## Berita pertanian

Buka `/berita` untuk kabar pertanian/perkebunan dari ANTARA, ANTARA Bali, Ditjen Perkebunan Kementan dan detikFinance. Judul, cuplikan, tanggal dan artikel asli disertakan. **Jelaskan dampaknya** memakai konfigurasi Gemini yang sudah ada untuk menjelaskan kemungkinan pengaruh terhadap harga; angka PIHPS tetap ditampilkan terpisah, dan AI tidak membuat angka ramalan. Filter topik/komoditas/sumber dan pencarian tersedia, dengan carousel hingga sembilan berita terbaru di beranda. Semua berita memiliki foto sumber atau ilustrasi pertanian lokal yang diberi label jika foto sumber tidak tersedia.

Jalankan `php artisan migrate` dan `php artisan news:sync` pada pemasangan baru, lalu bangun aset dengan `npm run build`. Feed diminta ulang setiap lima menit saat penjadwal aktif; kunjungan beranda/daftar berita juga memeriksa sumber bila data terakhir sudah lebih dari lima menit. Jika sumber gagal, berita terakhir tetap dapat dibaca. Admin dapat memperbarui sumber secara manual dari halaman berita. Tidak ada API key berita tambahan. Lihat [panduan berita dan batas analisis AI](docs/agriculture-news.md).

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
