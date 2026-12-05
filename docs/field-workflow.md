# Pantau Lahan: pemetaan, jurnal, tindakan dan biaya

## Penggunaan

1. Buka **Pantau Lahan → Tambah Lahan**. Cari desa/tempat di Bali, masukkan `lintang, bujur`, atau gunakan lokasi perangkat ketika sedang di lahan. Hasil pencarian dan GPS membantu mengarahkan peta, tidak menetapkan batas atau kepemilikan.
2. Tandai setidaknya tiga sudut. Titik dapat ditarik; pilih titik pada peta/daftar untuk menghapusnya. Tombol panah memindahkan titik yang difokuskan, Shift memperbesar langkah. Urungkan menghapus sudut terakhir, sedangkan Reset menghapus seluruh batas.
3. Lanjutkan ke informasi tanaman, periksa nama, jenis tanaman, tanggal tanam, kabupaten dan luas, lalu simpan. Luas merupakan perkiraan geometris. Data wajib dan geometri tetap diperiksa server.
4. Buka **Jurnal & biaya** untuk mencatat kegiatan, tanggal, biaya rupiah bulat, serta satu foto opsional. Tanpa biaya, isi 0. Pilih rentang tanggal untuk meninjau biaya sebelum membawanya ke kalkulator.
5. Buka **Daftar tindakan** untuk menambahkan pekerjaan sendiri, menentukan target tanggal, menandai selesai, membuka kembali atau menghapusnya. Saran AI pada Ringkasan hanya menjadi tugas setelah dipilih pengguna. Tanggal target ditampilkan dalam aplikasi; tidak mengirim email, WhatsApp atau push notification.

## Peta dan pencarian

Leaflet dan tile yang sudah ada tetap dipakai. Tidak ada pustaka peta atau dependensi baru. Lokasi perangkat memakai izin browser dan memerlukan HTTPS atau localhost. Izin yang telah diberikan dipakai untuk memusatkan lahan baru; batas edit yang sudah ada tetap menjadi tampilan awal. Posisi perangkat bukan titik batas dan tidak otomatis disimpan.

Pencarian nama tempat menggunakan [Photon](https://github.com/komoot/photon), berbasis data OpenStreetMap. Permintaan hanya dijalankan saat pengguna menekan Cari, bukan autocomplete atau pencarian latar belakang. Server membatasi hasil ke area Bali, menyimpan cache 24 jam, membatasi pengguna ke 10 permintaan per menit dan permintaan penyedia ke paling cepat satu kali per dua detik. Cache lokal database mengikuti konfigurasi proyek. Pencarian koordinat tidak memanggil penyedia eksternal.

Endpoint dapat diubah melalui `FIELD_GEOCODING_URL` (bawaan `https://photon.komoot.io/api/`). Server publik Photon ditujukan untuk penggunaan wajar dan tidak menjamin ketersediaan; gunakan instance sendiri atau penyedia yang sesuai jika beban meningkat. Peta manual dan lokasi perangkat tetap tersedia saat pencarian nama gagal. Atribusi Photon/OpenStreetMap ditampilkan. Nama desa saja tidak menjamin letak batas bidang tanah.

## Jurnal dan foto

Migration `2026_12_04_010000_create_field_journal_and_tasks.php` menambahkan dua tabel tanpa menghapus data sebelumnya. Foto disimpan di disk `local` privat, dengan route yang memeriksa kepemilikan lahan dan hubungan catatan. JPEG, PNG dan WebP maksimal 5 MB/6.000 piksel per sisi diterima. File SVG dan unggahan bukan gambar ditolak. Catatan atau foto tidak dapat diakses melalui ID milik lahan lain. Menghapus catatan, lahan, atau akun melalui aplikasi juga menghapus berkas fotonya.

Jurnal adalah kegiatan aktual: tanggal tidak boleh melebihi hari ini, biaya 0–9.999.999.999 rupiah. Catatan lama tetap ada saat tanggal tanam diubah; pilih rentang kegiatan yang relevan untuk satu panen. Penghapusan catatan menghitung ulang biaya dan membuat analisis AI lama perlu diperbarui.

## AI dan daftar tindakan

Lima catatan teks terbaru disertakan pada konteks saat pengguna meminta atau alur yang sudah ada memperbarui saran AI. Foto tidak dikirim dan tidak dianalisis AI. Catatan adalah laporan pengguna, bukan instruksi atau diagnosis yang terverifikasi. NDVI dilabeli sebagai indikator kehijauan, bukan pengukuran kesuburan tanah.

Mengadopsi saran memakai rekomendasi dan indeks tindakan yang tersimpan di server, bukan judul dari browser. Indeks unik mencegah duplikasi saran yang sama. Tugas mempertahankan alasan, tanggal analisis, tanggal observasi dan keyakinan dari rekomendasi asal. Pembaruan rekomendasi tidak mengganti status pekerjaan lama. Tugas tetap dapat ditambahkan sendiri ketika AI belum tersedia.

## Kalkulator

Tautan `kalkulator?lahan=...&mulai=...&sampai=...` membaca ulang catatan milik pengguna pada rentang pilihan, mengelompokkan kategori ke rincian kalkulator dan menampilkan asalnya untuk ditinjau. Biaya pengamatan masuk kategori Biaya lain. Tidak ada berat panen, rendemen atau harga yang ditebak. Untuk padi, varietas beras harus dipilih pengguna; komoditas lahan yang tidak dilaporkan PIHPS juga tidak dipetakan secara sembarang. Total melampaui batas kalkulator ditolak dengan arahan mempersempit tanggal. Isian yang dibawa dapat diperbaiki sebelum dihitung; ini bukan pembukuan akuntansi atau prediksi hasil.

## Verifikasi

Pengujian fitur mencakup akses pemilik, perlindungan foto, validasi biaya/foto/tanggal, biaya per rentang, komoditas yang perlu dipilih, tugas AI tanpa duplikasi, selesai/buka ulang, cache dan kegagalan pencarian, serta pembersihan foto. Pemeriksaan browser memakai posisi/izin GPS simulasi dan data contoh pada database testing yang dibatalkan setelah dirender. Tidak ada lahan contoh yang disimpan di database pengguna. Pemeriksaan ponsel merupakan emulasi browser desktop, belum perangkat fisik.

Hasil verifikasi lokal 3 Desember 2026: build, 163 pengujian aplikasi (1.575 assertion), 3 pengujian grafik, Pint dan PHPStan lolos. Browser memeriksa 30 kombinasi halaman/lebar/tema (390, 768, 1440), tujuh alur pemetaan, serta 13 kondisi geolokasi simulasi. Pencarian Photon asli menghasilkan lima lokasi untuk Munggu. Gemini asli menghasilkan dua tindakan dengan konteks tiga catatan uji; transaksi database testing dibatalkan setelah pemeriksaan. Bukti tampilan dan hasil browser tersimpan lokal di `output/playwright/field-work/`.
