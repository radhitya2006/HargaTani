# Ulasan pembelian terverifikasi

Tahap ini menambahkan ulasan di **Pesanan Saya**. Pada pesanan selesai, pembeli memilih **Beri ulasan**, memberi rating 1–5 dan komentar opsional maksimal 500 karakter. Setelah dikirim, ulasan menggantikan formulir di detail pesanan. Petani yang menerima pesanan tersebut dapat membacanya. Tidak ada menu baru, unggahan foto, atau permintaan AI dalam alur ini.

## Relasi dan batas akses

- `Order::review()` adalah relasi satu-ke-satu ke `OrderReview`. `order_reviews.order_id` memiliki foreign key dan unique constraint. Pesanan yang memiliki ulasan tidak dapat dihapus langsung.
- Produk, pembeli, serta petani diturunkan dari pesanan; ID tambahan dari formulir tidak digunakan. `Product::reviews()` mengambil ulasan melalui pesanan, tanpa menyalin `product_id` dan `buyer_id` ke tabel ulasan.
- Hanya akun pembeli aktif yang memiliki pesanan berstatus `selesai` dapat mengirim ke `POST /pesanan/{order}/ulasan`. Petani, admin, pembeli lain, tamu dan akun nonaktif ditolak.
- `StoreOrderReviewRequest` menangani izin dan validasi. `CreateOrderReview` mengunci akun lalu pesanan dalam transaksi dan memeriksa ulang izin sebelum menyimpan. Pengiriman ulang mengembalikan ulasan asli, tidak membuat duplikat dan tidak mengubah isinya.
- Ulasan tidak mengubah stok, total transaksi atau riwayat status. Produk yang diarsipkan tetap dapat diulas untuk pembelian yang sudah selesai. Penghapusan akun pembeli tidak menghapus riwayat pesanan dan ulasannya.
- Daftar pesanan pembeli memuat relasi ulasan sekaligus. Formulir dan tampilan hasil berada di satu komponen `orders.review`, digunakan oleh detail pesanan pembeli dan petani. Teks ulasan di-escape oleh Blade.

## Pemasangan dan pengujian

Jalankan `php artisan migrate` dan `npm.cmd run build`. Migrasi menambah satu tabel tanpa mengubah data pesanan lama.

Tes: `php artisan test --filter=OrderReviewsTest`. Tes meliputi pembelian sampai ulasan, kepemilikan, seluruh status yang belum dapat diulas, validasi, duplikasi, relasi produk, akun nonaktif, riwayat setelah arsip/penghapusan akun, escaping, dan constraint database.

## Rating dan rangkuman untuk petani

**Produk Saya → Lihat Performa → Ulasan pembeli** menampilkan rata-rata rating dan jumlah ulasan seluruh waktu. Tab Penjualan mempertahankan laporan transaksi dengan filter periode tersendiri. Daftar ulasan berisi tiga ulasan per halaman dan tautan ke pesanan asal. Hanya pemilik produk yang dapat membukanya, termasuk untuk produk arsip.

`ProductReviews` menjadi sumber yang sama untuk statistik, daftar dan sampel AI: relasi produk → pesanan → ulasan, status pesanan selesai, serta ID petani pada pesanan sesuai pemilik produk. Rata-rata rating tidak dihitung oleh AI dan tetap mencakup ulasan tanpa komentar.

**Ringkas dengan AI** mengirim paling banyak 20 komentar terbaru yang tidak kosong ke Gemini hanya setelah tombol ditekan. Tidak mengirim nama/ID akun, alamat, kontak transaksi atau ID pesanan. Alamat email dan nomor telepon yang tertulis dalam komentar disamarkan. Komentar diperlakukan sebagai data tidak tepercaya. Jawaban harus singkat, kualitatif dan memiliki ID bukti yang valid; angka baru, HTML, tautan atau sumber yang tidak dikenal ditolak. Aplikasi membuat sendiri tautan bukti ke pesanan milik petani. Ringkasan valid disimpan di cache selama satu jam, dengan kunci berdasarkan produk, model, dan sampel komentar. Komentar atau rating sumber yang berubah membuat kunci baru, sehingga hasil lama tidak dipakai untuk data berbeda. Kegagalan tidak disimpan. Gangguan koneksi dan respons sementara 500/502/503/504 dicoba ulang satu kali, dengan batas waktu sepuluh detik per percobaan agar total tetap di bawah waktu tunggu browser. Kesalahan autentikasi atau kuota tidak dicoba ulang. Seeder tidak membuat jawaban AI. Jika layanan tetap gagal, rating/ulasan tetap tersedia dan tombol bisa dicoba kembali.

`LocalReviewSeeder` menambahkan ulasan berlabel `[DEMO]` hanya pada 36 token pesanan milik `LocalDemoSeeder` yang statusnya selesai dan memiliki riwayat penyelesaian. Contohnya meliputi kesegaran, kemasan, ukuran, kerusakan, pelayanan, dan pengantaran, dengan rating beragam dalam satu produk. Seeder dapat memperbarui pasangan rating/komentar yang persis dikenali sebagai contoh bawaan; ulasan manual, akun, produk, dan pesanan tetap utuh. Jalankan `php artisan db:seed --class=LocalReviewSeeder` untuk melengkapi atau memperbarui contoh demo lama. Pengulangan tidak menambah duplikat. Seeder ini juga dipanggil otomatis oleh `LocalDemoSeeder`. Keduanya hanya boleh berjalan pada lingkungan lokal.

Tes tambahan: `php artisan test --filter=ProductReviewInsightsTest` dan `npm.cmd run test:reviews`.

## Ulasan publik pada Detail Hasil Panen

Detail produk menampilkan rating seluruh ulasan yang memenuhi relasi tersebut dan tiga ulasan per halaman. Tautan rating di informasi produk menuju bagian ulasan. Daftar memakai komponen rating dan entri yang sama dengan halaman petani, dengan mode publik tanpa identitas pembeli, ID/tautan pesanan, atau informasi transaksi. Email dan nomor telepon dalam komentar disamarkan; teks tetap di-escape. Formulir pembeli menjelaskan bahwa ulasan tampil di halaman produk.

Produk draf, arsip, dan milik petani nonaktif tetap tidak tersedia untuk publik. Stok habis tidak menghapus pengalaman pembelian sebelumnya. Katalog tidak memanggil AI; rangkuman hanya dapat diminta pemilik melalui Lihat Performa. Tes `CatalogReviewsTest` memeriksa cakupan relasi, statistik dan pagination, privasi, escaping, serta kondisi kosong dan akses produk.
