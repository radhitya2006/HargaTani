# Dashboard analisis penjualan petani

Dashboard lama menampilkan jumlah produk tersedia, draf, stok habis, produk terbaru dan harga pasar. Pengembangan ini menambahkan evaluasi transaksi selesai tanpa tabel atau migrasi baru.

## File dan hubungannya

| File | Fungsi |
|---|---|
| `routes/web.php` | GET `/petani/dashboard`, GET `/petani/dashboard/ekspor`, POST `/petani/dashboard/analisis-ai`. Ketiganya memerlukan akun petani aktif; endpoint AI juga memakai pembatas permintaan yang sudah tersedia. |
| `app/Http/Controllers/DashboardController.php` | `petani()` menyiapkan halaman; `salesExport()` membuat laporan CSV; `salesAssistant()` memvalidasi pertanyaan, menghitung ulang laporan akun yang login, lalu meminta penjelasan Gemini. |
| `app/Support/FarmerSales.php` | `period()` memvalidasi tanggal. `report()` menghitung statistik, deret harian, perbandingan dan kontribusi produk. `facts()` membentuk kalimat bukti dari hasil hitung server. |
| `app/Models/Order.php` dan `OrderStatusChange.php` | Sumber data pesanan dan riwayat status. Kodenya tidak perlu diubah untuk dashboard ini. |
| `resources/views/dashboard/farmer.blade.php` | Halaman dashboard yang memanggil komponen laporan bersama, diikuti ringkasan produk dan harga pasar. |
| `resources/views/components/sales-report.blade.php` | Tampilan laporan yang digunakan dashboard dan performa produk: periode, statistik, grafik/data harian, ekspor dan panel AI. Tidak ada salinan logika tampilan di kedua halaman. |
| `resources/views/products/index.blade.php` | Tombol Lihat Performa pada setiap produk milik petani. |
| `resources/views/products/performance.blade.php` | Identitas produk, harga/stok saat ini, tombol kembali dan komponen laporan yang dibatasi ke produk tersebut. |
| `app/Http/Controllers/ProductController.php` | `performance()` memeriksa kepemilikan produk, meminta laporan produk dan menampilkan halaman. |
| `resources/css/workspace.css` | Gaya dashboard memakai warna/jenis huruf workspace; tinggi tabel dan jawaban dibatasi supaya halaman tetap ringkas. |
| `resources/js/farmer-sales.js` | Chart.js, pergantian tab, halaman tabel berisi tujuh hari, tombol pertanyaan cepat, permintaan AI, dan tombol Mulai baru. |
| `resources/js/app.js` | Memuat modul `farmer-sales.js`. |
| `app/Services/GeminiAssistant.php` | `explainFarmerSales()` menyusun instruksi, memakai koneksi Gemini yang sudah ada, dan memvalidasi jawaban. |
| `app/Support/CsvExport.php` | Utilitas ekspor yang sudah ada, termasuk perlindungan formula spreadsheet pada teks pengguna. |
| `tests/Feature/FarmerSalesDashboardTest.php` | Pengujian statistik, tanggal, akun, CSV, konteks AI dan jawaban yang tidak valid. |
| `tests/Feature/ProductPerformanceTest.php` | Pengujian laporan satu produk, penyebut kontribusi, riwayat harga, akses pemilik, ekspor dan konteks AI. |

## Alur saat membuka dashboard

1. Browser meminta URL dashboard beserta `from` dan `to`.
2. Middleware memeriksa sesi, akun aktif dan peran petani.
3. Controller memakai ID dari sesi, bukan ID petani dari formulir.
4. `FarmerSales` menggabungkan pesanan selesai dengan waktu pertama berstatus selesai pada `order_status_changes`.
5. Data periode terpilih dan periode pembanding dihitung, kemudian dikirim ke Blade.
6. Blade menyediakan laporan yang dapat dibaca tanpa JavaScript. Chart.js menampilkan grafik tambahan saat JavaScript tersedia.

## Aturan perhitungan

- Rentang awal adalah Bulan ini, dari tanggal satu sampai hari ini di Bali. Rentang pilihan maksimal 90 hari dan tidak boleh melewati hari ini.
- Bulan ini memakai tanggal sepadan bulan sebelumnya: 1–5 Desember dibandingkan 1–5 November. Jika tanggal akhirnya tidak tersedia, rentang sebelumnya berhenti pada akhir bulan itu, tanpa menggandakan tanggal. Februari penuh yang dipilih melalui Bulan ini tetap dibandingkan sampai tanggal sepadan Januari, bukan otomatis sampai akhir Januari.
- Bulan lalu membandingkan dua bulan kalender penuh. Misalnya November dibandingkan Oktober. Jumlah hari dapat berbeda; dashboard menampilkan durasi dan rata-rata penjualan per hari kalender (termasuk hari tanpa penjualan).
- 30 hari terakhir dan Pilih tanggal memakai periode berurutan dengan jumlah hari sama. Misalnya 6 November–5 Desember dibandingkan 7 Oktober–5 November. Tabel dan grafik disejajarkan menurut urutan hari dalam periode, bukan diklaim sebagai tanggal kalender yang sama.
- Tanggal yang tidak ada ditampilkan sebagai tanda kosong dan nilai `null`, berbeda dari hari valid tanpa transaksi yang bernilai nol. Seluruh transaksi tetap dihitung satu kali. Rata-rata per hari adalah total nilai penjualan dibagi jumlah hari kalender pada masing-masing periode. Metrik ini menormalkan panjang periode, bukan membuktikan penyebab perubahan atau menghilangkan pengaruh musim/hari kerja.
- `FarmerSales::forRequest()` menentukan metode pembanding untuk halaman, CSV dan AI. Tautan ekspor dan formulir AI membawa `comparison` beserta tanggal agar ketiganya konsisten.
- Hanya pesanan berstatus akhir `selesai` milik petani yang dihitung. Status menunggu, diterima, ditolak dan dibatalkan tidak masuk nilai penjualan.
- Waktu penyelesaian memakai `MIN(created_at)` dari riwayat status selesai. Duplikasi riwayat tidak menggandakan pesanan. Pesanan selesai tanpa riwayat tidak ditebak tanggalnya; jumlah yang dikecualikan diberi keterangan.
- Nilai penjualan memakai `total_price` yang disimpan pada pesanan. Mengubah harga produk saat ini tidak mengubah penjualan historis.
- Berat dihitung dalam satuan perseratus kilogram. Rata-rata nilai pesanan dibulatkan ke rupiah terdekat.
- Persentase perubahan tidak dihitung jika nilai periode sebelumnya nol. Kontribusi produk memakai bagian nilainya terhadap seluruh nilai penjualan periode terpilih.
- Nilai ini bukan laba dan bukan verifikasi bahwa pembayaran telah diterima, karena pembayaran aplikasi disepakati langsung.

## Alur AI

AI dipanggil hanya setelah petani mengirim pertanyaan. Server menghitung ulang laporan dari database; angka dan ID petani yang disisipkan klien tidak dipercaya. Konteks hanya berisi fakta laporan, nama produk dan percakapan pendek; tidak menyertakan nama, email, kontak atau alamat pembeli.

Gemini menerima pertanyaan, fakta dan maksimal empat pesan sebelumnya. Jawabannya berupa JSON dengan `supported`, `explanation` dan `evidence_ids`. Penjelasan bersifat kualitatif; `FarmerSales::evidence()` mengubah ID bukti menjadi angka acuan berlabel yang nilainya berasal dari laporan server. Angka baru dalam teks AI, HTML, tautan dan ID bukti yang tidak dikenal ditolak. Frontend menambahkan setiap pertanyaan dan balasan secara berurutan, termasuk angka acuan, panduan di luar cakupan, laporan kosong, serta pesan gagal. Riwayat sebelumnya tetap dapat dibaca dengan menggulir panel selama halaman masih terbuka. Batas empat pesan hanya berlaku untuk konteks yang dikirim ke Gemini, bukan jumlah percakapan yang ditampilkan. Tombol Mulai baru menghapus seluruh riwayat tampilan dan konteks sementara tersebut. Memuat ulang halaman atau mengganti periode membuka laporan baru tanpa riwayat sebelumnya.

Pertanyaan harus berkaitan dengan laporan periode terpilih. Untuk periode lain, ubah filter dahulu. Tanya Tani AI yang sudah ada tetap menjadi tempat pertanyaan pertanian umum. Perubahan harga, stok, pesanan, prediksi dan perhitungan laba tidak dijalankan oleh panel ini. Tidak ada pengiriman ke Gemini saat sekadar membuka dashboard.

Pertanyaan yang diketik sendiri menggunakan alur yang sama dengan tombol contoh; tidak ada daftar pertanyaan wajib. Bahasa sehari-hari seperti "kok penjualanku turun ya, apa yang perlu dicek?" dijawab menggunakan fakta yang tersedia dan keterbatasannya. Tidak tersedianya penyebab eksternal bukan alasan menolak seluruh pertanyaan evaluasi. AI tetap tidak boleh menebak penyebab, laba atau ramalan. Pertanyaan yang sepenuhnya di luar evaluasi laporan tetap ditolak. Perilaku ini berlaku pada dashboard dan rincian produk melalui `explainFarmerSales()` yang sama.

Jika tidak ada transaksi pada kedua periode, API key kosong, layanan gagal atau jawaban tidak valid, panel menampilkan pesan dan laporan manual tetap berfungsi. Percakapan hanya ada di memori halaman, tidak disimpan ke database atau localStorage.

Pertanyaan di luar cakupan mendapat balasan panduan tetap di area jawaban, bersama pertanyaan pengguna. Backend menandainya `supported=false`, `ai_generated=false` dan bukti kosong; pesan ini bukan hasil analisis atau kegagalan koneksi. Laporan tanpa transaksi pada kedua periode juga memberikan balasan panduan dengan HTTP 200 tanpa memanggil Gemini. Pesan panduan tidak dimasukkan ke konteks percakapan. Kolom langsung dikosongkan saat Kirim ditekan, sehingga pertanyaan berikutnya dapat ditulis tanpa menghapus pertanyaan lama. Gangguan layanan, validasi, sesi atau koneksi ditampilkan bersama pertanyaan yang sudah dikirim dan tombol Kirim ulang. Tombol tersebut mengirim pertanyaan gagal yang sama tanpa menghapus draf pertanyaan baru. Tombol Mulai baru dapat membersihkan semua jenis balasan tersebut.

Enter mengirim pertanyaan; Shift+Enter membuat baris baru. Saat dikirim, pertanyaan dan pesan tunggu langsung tampil di panel, tombol berubah menjadi Mengirim dan pengiriman ganda dicegah sampai permintaan selesai. Kolom tidak dikunci hanya karena laporan kosong: backend menjelaskan bahwa belum ada pesanan selesai dan pengguna perlu memilih periode lain, tanpa memanggil Gemini atau mengarang analisis.

Kolom tetap dapat diketik saat menunggu balasan. Draf pertanyaan berikutnya tidak dihapus ketika jawaban tiba, termasuk jika isinya sama dengan pertanyaan yang baru dikirim. Tombol Batalkan menghentikan permintaan dan langsung membuka kembali tombol kirim sambil mempertahankan draf serta seluruh riwayat sebelumnya. Pertanyaan yang dibatalkan ditandai pada balasannya; balasan permintaan lama tidak dapat menimpa percakapan baru. Balasan baru mengikuti posisi terbaru jika pengguna berada di bawah panel, tetapi tidak memindahkan posisi gulir saat pengguna membaca riwayat lama. Setelah berhasil, gagal, atau dibatalkan, tombol kembali dapat digunakan. Inisialisasi panel AI dilakukan sebelum grafik sehingga kegagalan grafik tidak mengunci formulir. Pengujian interaksi ini dapat dijalankan dengan `npm.cmd run test:sales` tanpa koneksi Gemini.

## Cara mencoba

Pilih periode dan tekan Terapkan. Kolom tanggal hanya muncul ketika memilih Pilih tanggal. Tab Grafik dan Data harian saling menggantikan di dalam kartu yang sama; tabel menampilkan tujuh hari per halaman melalui tombol Sebelumnya/Berikutnya. Semua data tetap tersedia dalam ekspor CSV. Tanpa JavaScript, tabel berada dalam area gulir terbatas dan laporan serta ekspor tetap berfungsi. Tidak ada accordion tabel atau bukti AI yang memanjangkan halaman.

Masuk sebagai petani, buka Dashboard Petani, pilih periode, periksa tabel harian, lalu ekspor CSV. Dengan `LocalDemoSeeder`, periode 30 hari terakhir dan pembandingnya memuat transaksi contoh. Tanyakan “Produk mana yang paling berpengaruh pada perubahan penjualan?” dan cocokkan bukti jawaban dengan tabel. Coba juga akun petani lain untuk memeriksa pemisahan data.

Pengujian proyek secara normal memakai database MySQL pengujian yang terpisah sesuai `phpunit.xml`: `php artisan test --filter=FarmerSalesDashboardTest`. Build frontend: `npm.cmd run build`.

## Performa produk dalam Produk Saya

Buka Produk Saya lalu pilih Lihat Performa. Halaman ini juga dapat dibuka lewat nama produk dalam tabel Kontribusi produk pada dashboard; periode yang sedang dipilih ikut dibawa. Tombol Kembali ke Produk Saya dan Kelola produk tersedia di atas, tanpa menambah menu sidebar atau accordion.

Rute GET `/petani/produk/{product}/performa` menampilkan halaman; GET `/petani/produk/{product}/performa/ekspor` dan POST `/petani/produk/{product}/performa/analisis-ai` menggunakan controller ekspor dan AI yang sama dengan dashboard. Ketiganya memeriksa peran dan kepemilikan produk di server. Petani lain tidak dapat membaca data dengan mengganti ID produk.

`FarmerSales::forRequest()` menerima produk opsional. Laporan dashboard mencakup seluruh produk akun, sedangkan laporan produk membatasi statistik, deret harian, daftar produk, CSV dan konteks AI ke produk itu. Penyebut kontribusi tetap memakai seluruh nilai pesanan selesai milik petani pada periode yang sama. Contoh: produk menghasilkan Rp50.000 dari total penjualan petani Rp200.000, kontribusinya 25%. Jika total petani nol, persentase belum tersedia; jika produk tidak terjual tetapi produk lain terjual, kontribusinya 0%.

Harga dan stok di bagian atas diberi label saat ini. Keduanya bukan riwayat periode terpilih dan tidak dipakai menghitung nilai transaksi lama. Kontribusi bukan laba, margin, persentase stok terjual atau prediksi stok habis. AI hanya menjelaskan data penjualan produk dan kontribusinya, tanpa mengklaim peringkat produk lain. Membuka halaman tidak memanggil Gemini.

Laporan penjualan memakai relasi pesanan/produk dan riwayat status yang sudah tersedia. Halaman Performa Produk kini memiliki tab Penjualan dan Ulasan pembeli agar keduanya dapat dibaca tanpa menumpuk panel. Tab Ulasan pembeli menampilkan semua waktu, terpisah dari filter periode penjualan. Rating, ulasan, data demo dan rangkuman Gemini dijelaskan di [panduan ulasan](order-reviews.md).
