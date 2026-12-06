@use('App\Services\PihpsBaliPrices')

<section class="home-price-guide" aria-labelledby="price-guide-title" id="panduan-harga">
    <div class="ht-wrap home-section">
        <header class="home-section-heading">
            <h2 id="price-guide-title">Angkanya terbuka.<br>Konteksnya juga.</h2>
            <p>Sebelum membandingkan harga, pastikan Anda membaca jenis harga, waktu pengamatan, dan satuan yang sama.</p>
        </header>
        <dl class="price-reading-list">
            <div><dt>Harga pasar</dt><dd>Referensi harga eceran pasar tradisional tingkat provinsi Bali dari <a href="{{ PihpsBaliPrices::SOURCE_URL }}">PIHPS Bank Indonesia</a>. Ini bukan harga penawaran setiap petani.</dd></div>
            <div><dt>Harga jual petani</dt><dd>Harga per kilogram pada penawaran produk. Petani mengisi harga, stok, dan lokasi pengambilan; periksa kembali detail produk sebelum memesan.</dd></div>
            <div><dt>Tanggal pengamatan</dt><dd>Tanggal pada harga menunjukkan waktu data diamati, bukan waktu Anda membuka halaman. Data berusia lebih dari tujuh hari diberi peringatan.</dd></div>
            <div><dt>Perubahan harga</dt><dd>Naik atau turun dihitung dari dua pengamatan terakhir yang tersedia. Jika tidak ada pembanding, perubahan belum dapat ditampilkan.</dd></div>
            <div><dt>Satuan dan jumlah</dt><dd>Harga ditampilkan dalam rupiah per kilogram. Jumlah pesanan dinyatakan dalam kilogram; periksa jumlah dan harga satuan pada rincian pesanan.</dd></div>
        </dl>
        <div class="price-guide-source">
            <flux:icon.information-circle class="size-5" aria-hidden="true" />
            <p>Harga yang tampil mengikuti data terakhir yang tersedia. Jika tanggalnya lama atau datanya belum ada, periksa sumber sebelum menjadikannya acuan.</p>
            <a class="home-text-action" href="{{ route('prices.index') }}">Buka data dan grafik <flux:icon.arrow-up-right class="size-4" /></a>
        </div>
    </div>
</section>

<section class="ht-wrap home-section home-faq" aria-labelledby="faq-title" id="pertanyaan-umum">
    <div><h2 id="faq-title">Biar lebih jelas<br>sebelum melangkah.</h2><p>Jawaban singkat tentang data, akun, dan pemesanan di HargaTani.</p></div>
    <div class="home-faq-list">
        <details><summary>Apakah harga pasar selalu sama dengan harga petani?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Tidak. Harga pasar adalah referensi eceran dari PIHPS. Harga jual pada produk ditentukan petani. Bandingkan komoditas, satuan, dan tanggalnya, lalu gunakan harga produk untuk memeriksa rincian pesanan Anda.</p></details>
        <details><summary>Mengapa tanggal harga belum berubah?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Halaman menampilkan pengamatan terakhir yang tersedia di sistem. Data tidak selalu bertanggal hari ini. Perhatikan tanggal dan peringatan data lama; sumber PIHPS dapat diperiksa melalui tautan pada panduan harga.</p></details>
        <details><summary>Apa yang perlu diperiksa sebelum memesan?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Periksa nama dan foto produk, harga per kilogram, stok, kecamatan, petani, serta lokasi pengambilan. Setelah masuk sebagai pembeli, isi jumlah kilogram dan catatan yang diperlukan, lalu periksa rincian sebelum mengirim pesanan.</p></details>
        <details><summary>Kapan saya bisa melihat kontak transaksi?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Kontak transaksi ditampilkan kepada pembeli dan petani yang terlibat setelah pesanan berstatus diterima. Informasi ini tidak ditampilkan sebagai kontak publik di katalog.</p></details>
        <details><summary>Bagaimana jika stok produk habis?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Produk diberi penanda habis ketika stoknya tidak tersedia. Pilih penawaran lain atau periksa kembali katalog. Ketersediaan diperiksa saat pesanan dikirim, sehingga stok dapat berubah dari saat Anda pertama melihat produk.</p></details>
        <details><summary>Apa bedanya akun pembeli dan petani?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Pembeli menjelajahi produk dan membuat pesanan. Petani mengelola produk serta menanggapi pesanan masuk. Pilih peran yang sesuai saat mendaftar; informasi harga pasar tetap bisa dibaca tanpa masuk.</p></details>
        @can('use-selling-price-calculator')
            <details><summary>Apakah hasil kalkulator menjadi harga jual otomatis?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Tidak. Kalkulator membantu menghitung biaya dan tambahan keuntungan per kilogram dari isian Anda. Hasilnya adalah perhitungan pendukung; harga produk tetap diisi oleh petani.</p></details>
        @endcan
        <details><summary>Mengapa asisten harga belum tersedia?<flux:icon.plus class="size-5" aria-hidden="true" /></summary><p>Asisten hanya aktif jika layanan pendukungnya sudah tersedia. Saat asisten belum dapat digunakan, data harga, grafik, dan katalog tetap dapat dibuka melalui halaman masing-masing.</p></details>
    </div>
</section>
