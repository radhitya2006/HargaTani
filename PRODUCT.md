# HargaTani

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Petani dan pembeli hasil panen di Bali, dengan penggunaan ponsel sebagai prioritas. Admin memantau akun dan sinkronisasi harga. Persona dalam PRD merupakan hipotesis, bukan hasil riset lapangan.

## Product Purpose

Memprioritaskan pemantauan harga pertanian Bali beserta tanggal dan sumbernya, perbandingan wilayah, serta perhitungan biaya, harga jual, dan simulasi usaha tani. AI membantu memahami pertanyaan harga dan menjelaskan perhitungan. Katalog hasil panen dan pemesanan tetap tersedia sebagai alur pendukung.

## Capabilities and Constraints

Authentication visual direction (2 December 2026): use the white leaf/terrace logo shown in the user's reference, a glass form panel, and a visible rice-field landscape. Keep native form behavior and readable light/dark states. Colored logo variants remain appropriate on pale surfaces for contrast.

Laravel 13, Blade, Livewire, Flux, Tailwind, Vite, Chart.js, MySQL. Pertahankan autentikasi, hak akses, route yang sudah ada, PIHPS, dan seluruh transisi pesanan. Harga pasar adalah referensi eceran dalam Rp/kg untuk Bali, Denpasar, Singaraja, Badung, dan Tabanan, berbeda dari harga jual dan stok yang dimasukkan petani. Dua belas varian meliputi enam kualitas beras, bawang merah, bawang putih, serta empat varian cabai. Ketersediaan bergantung pada wilayah dan pengamatan sumber. Favorit akun dan riwayat perhitungan menggunakan tabel tambahan; tidak ada perubahan pada alur pesanan. Kalkulator mendukung biaya terperinci, susut, konversi gabah dengan rendemen pengguna, markup, laba/rugi, titik impas, dan skenario. Gemini opsional; keluaran terstruktur divalidasi dan semua angka dihitung atau diambil oleh aplikasi. Pembayaran dan pengambilan tetap disepakati langsung, tidak diproses platform. Lihat docs/monitoring-calculator.md untuk batasan dan operasi.

## Brand Commitments

3 Desember 2026: logo HargaTani saat ini dipertahankan. Three.js dan visualisasi 3D dihapus atas permintaan pengguna. Arah beranda kini fotografi pertanian dengan kaca putih/pearl, teks hijau gelap, animasi gulir 2D yang selektif, serta versi statis dan latar solid. Panel kaca tetap pucat dan terbaca pada lingkungan mode gelap; tabel dan informasi padat tetap memakai permukaan opak.

Nama HargaTani dan konteks pertanian Bali dipertahankan. Bahasa Indonesia sederhana. Pada 2 Desember 2026 pengguna memperluas permintaan menjadi remake seluruh desain termasuk logo dan semua gambar; ini menggantikan batasan mempertahankan logo dan aset lama. Detail kreatif didelegasikan eksplisit. Gambar editorial baru yang dibuat AI ditandai sebagai ilustrasi, tidak boleh menggantikan foto produk pengguna atau mengarang identitas petani.

## Evidence on Hand

4 Desember 2026: berita pertanian/perkebunan menampilkan judul, cuplikan RSS, waktu dan tautan penerbit terpilih (ANTARA, ANTARA Bali, Ditjen Perkebunan, detikFinance). InfoSAWIT dinonaktifkan. Setiap berita memiliki foto sumber atau ilustrasi lokal berlabel; feed diperiksa setiap lima menit dan saat kunjungan bila sudah lama. Beranda menyediakan carousel berita otomatis dengan kontrol jeda dan reduced motion. AI menjelaskan kemungkinan mekanisme pengaruh pada harga berdasarkan cuplikan dan acuan PIHPS yang sesuai, tanpa angka ramalan, klaim sebab-akibat pasti atau harga pengganti untuk komoditas yang tidak dipantau. Analisis dan harga sumber ditampilkan terpisah. Empat profil tim beserta foto aktual disertakan sebagai aset dan diimpor saat migrasi tanpa menimpa suntingan lokal. Lihat docs/agriculture-news.md.

Foto beranda petani dan sawah, foto autentikasi terasering, tiga foto komoditas, logo terang dan gelap di public/. Harga berasal dari database PIHPS, produk dan pesanan berasal dari pengguna. Tidak ada bukti testimoni, volume transaksi, atau peningkatan pendapatan yang boleh dikarang.

## Product Principles

- Informasi harga, satuan, tanggal, dan asal data selalu terbaca.
- Tugas inti mudah ditemukan dan dapat dilakukan di ponsel.
- Harga pasar, estimasi, dan harga jual petani dibedakan.
- Keadaan kosong atau gagal dijelaskan dengan tindakan yang nyata.
- Ekspresi beranda tidak menghambat tugas dashboard dan transaksi.

## Accessibility & Inclusion

Navigasi keyboard, fokus terlihat, target sentuh minimal 44px, kontras memadai, dukungan reduced motion, mode terang dan gelap. Konten inti tidak bergantung pada animasi atau hover.
