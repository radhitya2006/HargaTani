# Berita pertanian dan penjelasan dampak harga

Halaman `/berita` mengumpulkan judul, cuplikan RSS maksimal 300 karakter, tanggal terbit, URL artikel, topik, komoditas yang disebut, serta URL gambar yang disertakan penerbit. Aplikasi tidak menyalin artikel lengkap. Tautan artikel asli dan kredit penerbit tetap terlihat. Berita diurutkan menurut tanggal terbit, bukan waktu impor, dan ditampilkan juga pada cuplikan beranda.

## Sumber dan pembaruan

Feed telah diperiksa dari lingkungan lokal pada 3–4 Desember 2026:

- [ANTARA News, kanal bisnis](https://www.antaranews.com/rss/ekonomi-bisnis.xml): berita relevan disaring menurut istilah pertanian, pangan dan komoditas.
- [ANTARA Bali, kanal ekonomi](https://bali.antaranews.com/rss/ekonomi.xml): penyaringan yang sama untuk konteks Bali.
- [Ditjen Perkebunan Kementan](https://ditjenbun.pertanian.go.id/feed/): kanal perkebunan.
- [detikFinance](https://finance.detik.com/rss): berita ekonomi yang disaring untuk pertanian/pangan, dengan gambar dari feed penerbit. Menggantikan InfoSAWIT.

Daftar dan host tautan/gambar yang diizinkan ada di `config/news.php`. Tidak memerlukan API key berita. Feed Kompas yang diuji tidak tersedia, sementara Google News tidak menyertakan foto per artikel pada feed pencarian yang diuji; detikFinance dipilih karena respons aktif, item relevan dan lampiran gambar. RSS ekonomi umum ANTARA kurang relevan; kanal bisnis memberikan berita pangan yang sesuai. Ketersediaan dan banyaknya artikel mengikuti feed penerbit, bukan arsip lengkap situs. Artikel dari sumber yang telah dinonaktifkan tidak ditampilkan di daftar, beranda, rekomendasi atau detail, meskipun arsip database lokal tidak dihapus.

Jalankan `php artisan migrate` untuk tabel `news_articles` dan `news_feed_statuses`, kemudian `php artisan news:sync`. Admin juga dapat memakai **Perbarui sumber berita** di halaman berita. Jadwal `news:sync` berjalan setiap lima menit melalui penjadwal Laravel yang sudah ada; laptop, MySQL dan penjadwal harus aktif. Beranda dan daftar berita juga meminta feed baru jika pemeriksaan terakhir sudah lebih dari lima menit. Kunci cache membatasi permintaan bersamaan/berulang; header `no-cache` meminta data baru ke penerbit. Pengunjung tidak menunggu pengambilan feed pada setiap klik jika baru saja diperiksa. `NEWS_REFRESH_ON_VISIT=false` dapat mematikan pembaruan saat kunjungan, tanpa mematikan jadwal. Akun selain admin tidak dapat mengubah sumber atau memaksa impor manual.

Semua kartu dan detail memiliki gambar: foto dari feed diprioritaskan; jika tidak tersedia atau gagal dimuat, aplikasi memakai gambar pertanian lokal sesuai komoditas dan memberi label **Ilustrasi pertanian · bukan foto peristiwa**. Ilustrasi tidak disajikan sebagai bukti kejadian.

Beranda menampilkan hingga sembilan berita terbaru pada carousel gulir asli browser. Carousel maju satu berita setiap 6,5 detik selama terlihat dan tidak sedang digunakan. Tombol jeda/putar, sebelumnya/berikutnya, panah keyboard dan geser sentuh tersedia. Hover, fokus keyboard, interaksi manual, tab tersembunyi atau area di luar layar menghentikan putaran. Reduced motion mematikan autoplay dan memakai perpindahan manual instan. Tanpa JavaScript, seluruh berita tetap berada di deretan yang bisa digeser.

Impor memakai URL feed yang tetap, batas koneksi/waktu dan ukuran XML, maksimal 200 item per feed, serta menolak DTD/entity XML dan tautan di luar host sumber. URL pelacakan dihapus untuk deduplikasi. Tanggal hilang, tidak valid, lebih dari 120 hari atau lebih dari dua jam di masa depan dilewati. Zona waktu penerbit dikonversi ke zona aplikasi sebelum disimpan, dan ditampilkan dalam WITA. Jika sumber gagal, berita yang tersimpan tidak dihapus dan status sumber menjelaskan kegagalan/umur pembaruan. Pemeriksaan berhasil dengan nol berita dapat berarti tidak ada item relevan dalam feed.

## AI dan acuan harga

**Jelaskan dampaknya** menggunakan `GEMINI_API_KEY` dan `GEMINI_MODEL` yang sudah dipakai fitur AI lain. Tidak ada API key tambahan. AI menerima judul, cuplikan RSS, nama/waktu sumber, kelompok komoditas yang dikenali, dan acuan PIHPS Bali yang sesuai. AI tidak membaca artikel lengkap, tidak diberi data akun atau foto pengguna, serta tidak mengakses tautan berita.

Keluaran terstruktur berisi dugaan arah tekanan harga, penjelasan mekanisme, relevansi untuk Bali, keterbatasan bukti, hal yang perlu dipantau, dan keyakinan rendah/sedang. Validasi menolak struktur salah, HTML/tautan, angka, serta harga atau persentase numerik yang dibuat model. UI menegaskan bahwa hasil adalah kemungkinan mekanisme, bukan kepastian sebab-akibat atau ramalan harga.

Harga yang ditampilkan dihitung/diambil aplikasi dari pengamatan PIHPS, dengan nama varian, satuan Rp/kg, wilayah Bali, tanggal dan peringatan data lama. Berita beras/padi/gabah dihubungkan ke varian beras eceran, dengan batas bahwa harga gabah berbeda. Cabai dan bawang menggunakan varian yang dipantau. Kopi, sawit, kakao, tebu dan komoditas lain yang tidak memiliki acuan tidak diberi harga pengganti. Tanggal dan sumber berita tetap dibedakan dari tanggal pengamatan harga.

Analisis disimpan maksimal 24 jam dan diperiksa terhadap hash isi berita, model, versi instruksi dan konteks harga. Perubahan acuan atau isi membuat analisis perlu diperbarui. Pergantian tanggal kalender saja tidak memanggil AI ulang; usia data harga dan batas 24 jam tetap diperiksa. Kunci atomik mencegah dua permintaan menghasilkan analisis yang sama secara bersamaan. Jika konteks berubah saat provider bekerja, hasil tidak disimpan dan pengguna diminta mencoba kembali. Batas publik berbagi limiter AI 10 permintaan per menit per akun/IP.

Saat belum dikonfigurasi atau provider gagal, berita dan harga tetap tersedia. Kegagalan tidak menghasilkan penjelasan palsu dan tidak menghapus analisis tersimpan. Formulir juga bekerja tanpa JavaScript melalui POST dan redirect; JavaScript menambahkan status memuat, penanganan gagal dan pembaruan hasil di tempat. Pada ponsel, filter bisa dibuka/tutup agar berita cepat dijangkau.

## Verifikasi

Suite khusus berita menguji RSS, penyaringan, URL/XXE, deduplikasi, waktu penerbit, data lama saat sumber gagal, hak akses, harga yang tidak tersedia, konteks PIHPS, cache/invalidation/TTL, output AI tidak valid, provider tidak tersedia, lock dan formulir native. Pengujian provider memakai respons palsu; dua berita asli (beras dan sawit) juga berhasil dianalisis melalui tombol pada browser lokal. Bukti pemeriksaan UI dan tangkapan layar berada di `output/playwright/news/` (diabaikan Git).

Berita berbasis RSS dapat singkat dan tidak memuat seluruh konteks kejadian; pembaca perlu membuka sumber lengkap. Kondisi internet dan perubahan endpoint penerbit dapat mengganggu pembaruan. Perangkat fisik dan Safari belum diuji.
