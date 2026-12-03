# Mengaktifkan login Google HargaTani

Pendaftaran email langsung menyimpan akun dan membuka dashboard tanpa kode verifikasi. Gmail atau SMTP tidak diperlukan untuk mendaftar dan masuk. Login Google tersedia setelah kredensial OAuth milik Anda diisi di `.env`.

## Login Google

1. Buka [Google Cloud Console](https://console.cloud.google.com/), buat atau pilih proyek HargaTani, lalu buka Google Auth Platform.
2. Isi Branding dan Audience. Selama aplikasi dalam status Testing, tambahkan alamat Gmail yang akan digunakan untuk mencoba login ke daftar Test users.
3. Di Clients, buat OAuth client bertipe **Web application**.
4. Tambahkan Authorized redirect URI persis seperti berikut:

   `http://127.0.0.1:8000/auth/google/callback`

5. Isi Client ID dan Client secret di `.env` lokal:

```dotenv
GOOGLE_CLIENT_ID=client-id-dari-google
GOOGLE_CLIENT_SECRET=client-secret-dari-google
GOOGLE_REDIRECT_URI=http://127.0.0.1:8000/auth/google/callback
```

Buka website dengan host `127.0.0.1` yang sama selama mencoba login. Untuk domain produksi, daftarkan callback HTTPS domain itu di Google dan ubah `GOOGLE_REDIRECT_URI`.

Aplikasi meminta identitas dasar saja: OpenID, profil, dan email. Pengguna Google baru memilih peran Pembeli atau Petani setelah kembali dari Google. Akun email yang sudah ada tidak digabung otomatis: masuk dengan kata sandi, buka Pengaturan profil, lalu pilih **Hubungkan akun Google**. Proses ini meminta konfirmasi kata sandi dan akun Google dengan email yang sama. Akun yang dinonaktifkan tetap ditolak.

Email akun Google baru tidak diminta kode verifikasi lokal. Untuk alamat Gmail atau domain Workspace yang sesuai, bukti verifikasi Google tetap dicatat. Akun Google memiliki kata sandi acak yang tidak ditampilkan; bila ingin memakai kata sandi lokal, gunakan Lupa kata sandi setelah email pemulihan diaktifkan. SMTP hanya dibutuhkan untuk pengiriman email seperti pemulihan kata sandi, bukan pendaftaran atau login.

Referensi: [Laravel Socialite](https://laravel.com/php/docs/13.x/socialite), [Google OAuth untuk aplikasi web](https://developers.google.com/identity/protocols/oauth2/web-server), dan [verifikasi identitas Google](https://developers.google.com/identity/gsi/web/guides/verify-google-id-token).

## Daftar lewat email

Formulir Daftar menyimpan akun Pembeli atau Petani ke database, lalu langsung masuk ke dashboard. Setelah keluar, pengguna dapat masuk lagi dengan email dan kata sandinya. Akun lama yang belum terverifikasi juga dapat masuk. Akun nonaktif dan peran yang tidak diizinkan tetap ditolak.

Setelah mengisi kredensial Google, bersihkan cache konfigurasi dengan PHP 8.3 yang tersedia di laptop:

```powershell
cd D:\Harga-Tani\HargaTani
$env:PHPRC = "D:\Harga-Tani\HargaTani\.runtime\php.ini"
& "C:\laragon\bin\php\php 8.3\php.exe" artisan config:clear
```
