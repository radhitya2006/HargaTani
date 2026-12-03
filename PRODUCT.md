# HargaTani

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Petani dan pembeli hasil panen di Bali, dengan penggunaan ponsel sebagai prioritas. Admin memantau akun dan sinkronisasi harga. Persona dalam PRD merupakan hipotesis, bukan hasil riset lapangan.

## Product Purpose

Memudahkan pengguna melihat harga pasar beserta tanggal dan sumbernya, menghitung harga jual, menjelajahi hasil panen, dan mencatat pemesanan langsung.

## Capabilities and Constraints

Authentication visual direction (2 December 2026): use the white leaf/terrace logo shown in the user's reference, a glass form panel, and a visible rice-field landscape. Keep native form behavior and readable light/dark states. Colored logo variants remain appropriate on pale surfaces for contrast.

Laravel 13, Blade, Livewire, Flux, Tailwind, Vite, Chart.js, MySQL. Pertahankan autentikasi, hak akses, route, validasi, database, perhitungan harga, PIHPS, dan seluruh transisi pesanan. Harga pasar adalah referensi eceran tingkat provinsi Bali dalam Rp/kg, berbeda dari harga jual dan stok yang dimasukkan petani. Tiga komoditas: bawang merah ukuran sedang, cabai merah besar, cabai rawit merah. Pembayaran dan pengambilan disepakati langsung, tidak diproses platform. Gemini opsional; jangan menyatakan AI tersedia tanpa konfigurasi. Chat pasar tamu mengikuti route yang sudah ada.

## Brand Commitments

3 Desember 2026: logo HargaTani saat ini dipertahankan. Three.js dan visualisasi 3D dihapus atas permintaan pengguna. Arah beranda kini fotografi pertanian dengan kaca putih/pearl, teks hijau gelap, animasi gulir 2D yang selektif, serta versi statis dan latar solid. Panel kaca tetap pucat dan terbaca pada lingkungan mode gelap; tabel dan informasi padat tetap memakai permukaan opak.

Nama HargaTani dan konteks pertanian Bali dipertahankan. Bahasa Indonesia sederhana. Pada 2 Desember 2026 pengguna memperluas permintaan menjadi remake seluruh desain termasuk logo dan semua gambar; ini menggantikan batasan mempertahankan logo dan aset lama. Detail kreatif didelegasikan eksplisit. Gambar editorial baru yang dibuat AI ditandai sebagai ilustrasi, tidak boleh menggantikan foto produk pengguna atau mengarang identitas petani.

## Evidence on Hand

Foto beranda petani dan sawah, foto autentikasi terasering, tiga foto komoditas, logo terang dan gelap di public/. Harga berasal dari database PIHPS, produk dan pesanan berasal dari pengguna. Tidak ada bukti testimoni, volume transaksi, atau peningkatan pendapatan yang boleh dikarang.

## Product Principles

- Informasi harga, satuan, tanggal, dan asal data selalu terbaca.
- Tugas inti mudah ditemukan dan dapat dilakukan di ponsel.
- Harga pasar, estimasi, dan harga jual petani dibedakan.
- Keadaan kosong atau gagal dijelaskan dengan tindakan yang nyata.
- Ekspresi beranda tidak menghambat tugas dashboard dan transaksi.

## Accessibility & Inclusion

Navigasi keyboard, fokus terlihat, target sentuh minimal 44px, kontras memadai, dukungan reduced motion, mode terang dan gelap. Konten inti tidak bergantung pada animasi atau hover.
