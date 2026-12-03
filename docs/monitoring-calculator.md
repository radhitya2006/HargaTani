# Pemantauan harga dan kalkulator usaha tani

HargaTani memprioritaskan pemantauan harga PIHPS dan perhitungan usaha tani. Marketplace, autentikasi, dan hak akses yang sudah ada tetap berjalan.

## Halaman

- `/pantauan-harga`: seluruh 12 varian pertanian, harga terakhir, perubahan terhadap pengamatan sebelumnya, tanggal pengamatan, status data, pencarian, urutan, favorit, dan ekspor CSV.
- `/bandingkan-harga`: perbandingan Denpasar, Singaraja, Badung, dan Tabanan pada satu tanggal yang sama. Sel kosong tetap kosong; label terendah hanya berlaku untuk wilayah dengan data.
- `/harga`: grafik dan riwayat komoditas. Rata-rata tujuh pengamatan merupakan ringkasan historis, bukan prediksi. Garis putus-putus pada jeda hanya meneruskan harga terakhir secara visual.
- `/kalkulator`: biaya sederhana atau terperinci, susut, konversi gabah ke beras opsional, markup, harga pilihan, hasil kondisi awal dan skenario.
- `/kalkulator/riwayat`: simpan, buka ulang, hapus, dan ekspor perhitungan milik akun sendiri. Membuka ulang memakai harga acuan terbaru; ekspor mempertahankan snapshot pada saat disimpan.

Kalkulator tetap tersedia untuk tamu, petani, dan admin. Pembatasan akun pembeli dipertahankan. Tamu dapat menyimpan favorit pada perangkat; favorit akun dan riwayat tersimpan di database. Riwayat dan favorit dihapus melalui relasi database ketika akun dihapus.

## Data dan pembaruan

Tanggal pengamatan berbeda dari waktu pemeriksaan sumber. Status memperhatikan akhir pekan dan perkiraan rilis pukul 14.00 WITA; kalender libur nasional belum diintegrasikan. Pada tampilan historis, status mengacu ke batas tanggal yang dipilih.

Jadwal pemeriksaan PIHPS adalah hari kerja pukul 14.15 dan 16.15 WITA. Keduanya memeriksa ulang rentang bawaan sinkronisasi, termasuk revisi pada pengamatan yang sudah ada. Jalankan penjadwal Laravel agar pembaruan otomatis berlangsung:

```powershell
php artisan schedule:work
```

Sinkronisasi manual satu wilayah:

```powershell
php artisan pihps:sync --daerah=badung
```

Gunakan PHP 8.3 atau lebih baru sesuai kebutuhan proyek. Endpoint dan sumber data PIHPS yang sudah dipakai tetap dipertahankan. Ketersediaan komoditas di tiap wilayah bergantung pada sumber.

## Perhitungan

- Berat layak jual = berat panen × (1 − susut/100), lalu × rendemen/100 hanya untuk konversi gabah. Hasil dibulatkan ke 0,01 kg sebelum perhitungan berikutnya.
- Rendemen harus diisi pengguna saat konversi dipilih; aplikasi tidak mengasumsikan angka konversi lapangan.
- Biaya per kg dan harga usulan memakai pembulatan rupiah terdekat, mempertahankan perilaku kalkulator sebelumnya.
- Harga usulan = biaya / berat layak jual × (1 + markup/100). Harga jual pilihan dapat menggantikannya untuk simulasi pendapatan.
- Pendapatan = berat layak jual × harga jual, dibulatkan ke rupiah terdekat. Selisih pendapatan dan biaya hanya mencakup biaya yang diisi.
- Harga impas dibulatkan ke atas ke rupiah berikutnya; minimum terjual dibulatkan ke atas ke 0,01 kg. Harga nol tidak menghasilkan pembagian dengan nol.
- Skenario mengubah harga, biaya, dan hasil terhadap kondisi awal. Biaya tambahan rupiah ditambahkan setelah perubahan persentase biaya.
- Perhitungan memakai desimal eksak dari Brick Math yang sudah tersedia. Kombinasi nilai yang melampaui batas representasi aman antarmuka ditolak.

Harga acuan adalah harga eceran, bukan harga produsen. Aplikasi tidak mengubah acuan tersebut menjadi harga jual petani secara otomatis.

## Pendamping AI

Integrasi memakai konfigurasi Gemini yang sudah ada:

```dotenv
GEMINI_API_KEY=
GEMINI_MODEL=
```

- Chat pada halaman harga membawa komoditas, wilayah, dan periode yang dipilih ke pertanyaan cepat maupun pertanyaan bebas.
- **Jelaskan hasil**: Gemini memilih urutan kalimat yang disusun dari hasil hitung aplikasi. Angka dan kalimat baru dari model tidak diterima.
- **Coba skenario**: Gemini mengekstrak perubahan persentase dan biaya tambahan rupiah. Server memvalidasi dan menghitung ulang. Skenario sebelumnya direset agar perubahan tidak bertumpuk tanpa diminta.
- **Susun isian**: Gemini mengekstrak total biaya, berat, dan isian yang disebutkan. Total biaya harus disebut eksplisit; AI tidak diminta menjumlahkan rincian biaya.
- Usulan perubahan ditampilkan dahulu dan baru masuk ke formulir ketika pengguna menekan **Terapkan isian usulan**. Bantuan AI tidak menyimpan perhitungan.
- Rincian dikirim ke Gemini hanya setelah pengguna meminta bantuan. Tidak ada pengiriman otomatis saat mengetik.
- Jika konfigurasi belum tersedia, kuota habis, koneksi gagal, atau keluaran model tidak valid, perhitungan manual tetap tersedia. Prediksi harga dan penyebab perubahan tanpa bukti berada di luar cakupan.

Perhitungan disimpan ulang oleh server dari isian tervalidasi. Nilai laba atau harga acuan yang dikirim oleh klien tidak dipercaya. Ekspor menggunakan snapshot tersimpan dan melindungi teks pengguna dari formula spreadsheet.

Rujukan: [metodologi PIHPS](https://www.bi.go.id/Hargapangan/Informasi/FAQ), [keluaran terstruktur Gemini](https://ai.google.dev/gemini-api/docs/structured-output).
