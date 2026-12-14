Di rilis versi v2612.0.0 di versi ini terdapat modul komentar pada artikel dan perbaikan lain yang diminta Komunitas.

Terimakasih [isi disini] yang telah berkontribusi langsung mengembangkan aplikasi OpenDK.


#### FITUR

1. [#1790](https://github.com/OpenSID/OpenDK/issues/1790) Fix: Tema default belum bisa diunggah karena theme.json belum ada.

#### BUG

1. [#1771](https://github.com/OpenSID/OpenDK/issues/1771) Administrator utama bisa mengubah email hanya untuk akunnya sendiri.
2. [#1770](https://github.com/OpenSID/OpenDK/issues/1770) Perbaiki foto pengurus tidak tersimpan saat tambah data baru.
3. [#1777](https://github.com/OpenSID/OpenDK/issues/1777) Sembunyikan identitas pelapor dan NIK pada API komplain.
4. [#1789](https://github.com/OpenSID/OpenDK/pull/1789) Desa dengan nama lebih dari satu kata tidak ditemukan (404) saat menggunakan database lokal.
5. [#1793](https://github.com/OpenSID/OpenDK/issues/1793) Fix: Perubahan data umum tidak langsung tampil pada API profil.
6. [#1802](https://github.com/OpenSID/OpenDK/issues/1802) Perbaikan Detail komplain slug tidak ada jadi 404, dan hapus 3 route user yatim.
7. [#1800](https://github.com/OpenSID/OpenDK/issues/1800)  Cegah 500 pada respons non-JSON dan tambah timeout di ApiService.
8. [#1801](https://github.com/OpenSID/OpenDK/issues/1801) Route /api/desa dan /testEmail menghasilkan 500 untuk pengunjung publik.
9. [#1805](https://github.com/OpenSID/OpenDK/issues/1805) Tambahkan timeout dan penanganan error pada pemanggilan HTTP di luar ApiService.
10. [#1795](https://github.com/OpenSID/OpenDK/issues/1795) Fix: Impor Toilet & Sanitasi berhasil tetapi redirect error 500 (nama route salah).
11. [#1796](https://github.com/OpenSID/OpenDK/issues/1796) Menghapus Jabatan Camat/Sekretaris membuat seluruh aplikasi error 500.
12. [#1797](https://github.com/OpenSID/OpenDK/issues/1797) Persentase belanja barang/jasa salah dan division by zero di AnggaranRealisasiChartService.
13. [#1798](https://github.com/OpenSID/OpenDK/issues/1798) Perbaikan Cache listDesa terus diperpanjang dan tidak membedakan parameter $all.
14. [#1799](https://github.com/OpenSID/OpenDK/issues/1799) Perbaikan getFeeds() error jika item RSS tidak punya author dan gagal per feed.
15. [#1813](https://github.com/OpenSID/OpenDK/issues/1813) Perbaikan Batasi unduh dokumen hanya untuk dokumen terbit dan belum kedaluwarsa.
16. [#1815](https://github.com/OpenSID/OpenDK/issues/1815) Dashboard admin 504 saat tabel visitors besar.
17. [#1817](https://github.com/OpenSID/OpenDK/issues/1817) Halaman Statistik Pengunjung (counter) sangat lambat: tabel visitors tanpa index.
18. [#1819](https://github.com/OpenSID/OpenDK/issues/1819) Label salah di Pengaturan Jenis Penyakit dan Tipe Regulasi.
19. [#1820](https://github.com/OpenSID/OpenDK/issues/1820) Halaman Visi dan Misi di website menampilkan tulisan "null" jika Visi/Misi belum diisi.
20. [#1821](https://github.com/OpenSID/OpenDK/issues/1821) Pesan validasi Event dan FAQ memakai label form.
21. [#1822](https://github.com/OpenSID/OpenDK/issues/1822) Tabel DataTables FAQ, Prosedur, dan Regulasi masih berbahasa Inggris.
22. [#1824](https://github.com/OpenSID/OpenDK/issues/1824) Tambah Slide tanpa gambar hanya menampilkan "Gagal!! Slide gagal ditambah!" tanpa menyebut penyebabnya.
23. [#1825](https://github.com/OpenSID/OpenDK/issues/1825) kunci versi FilePond dari unpkg agar logo Media Terkait bisa diunggah.
24. [#1833](https://github.com/OpenSID/OpenDK/issues/1833) Fix: pisahkan nama kategori Potensi dari ikon judul.
25. [#1857](https://github.com/OpenSID/OpenDK/issues/1857) Sinkronisasi Penduduk dari OpenSID Database Gabungan Gagal Diam-diam.
26. [#1834](https://github.com/OpenSID/OpenDK/issues/1834) fix(potensi): hapus data tidak lagi dilaporkan gagal karena berkas gambar.
27. [#1836](https://github.com/OpenSID/OpenDK/issues/1836) Fix: Hapus Prosedur menampilkan pesan "Prosedur berhasil disimpan!".
28. [#1838](https://github.com/OpenSID/OpenDK/issues/1838) fix(galeri): hapus isian Tipe Media ganda pada form galeri.
29. [#1839](https://github.com/OpenSID/OpenDK/issues/1839) fix(menu): perbaiki typo teks konfirmasi aktifkan/nonaktifkan menu.
30. [#1849](https://github.com/OpenSID/OpenDK/issues/1849) Fix: Menu Proses di Media Terkait terpotong tabel.
31. [#1851](https://github.com/OpenSID/OpenDK/issues/1851) BUG: daftar COA mencampur akun belanja dan pembiayaan di bawah Pendapatan.
32. [#1852](https://github.com/OpenSID/OpenDK/issues/1852) fix(jabatan): tombol tambah di Data Jabatan memakai create_url.


#### TEKNIS

1. [#1774](https://github.com/OpenSID/OpenDK/issues/1774) Konsolidasi: lebarkan kolom id ke BIGINT dan perintah geser id per desa.
2. [#1780](https://github.com/OpenSID/OpenDK/issues/1780) Audit HTTP verb route: GET mengubah state dan verb tidak sesuai aksi.
3. [#1843](https://github.com/OpenSID/OpenDK/issues/1843) Penyesuaian perbaikan Dependabot Alert.
4. [#1858](https://github.com/OpenSID/OpenDK/issues/1858) Refactor: ganti $request->get() dengan $request->input().

#### KEAMANAN

1. [#1781](https://github.com/OpenSID/OpenDK/issues/1781) Reflected XSS di halaman kategori potensi.
2. [#1782](https://github.com/OpenSID/OpenDK/issues/1782)Update user tanpa cek kepemilikan dan role mentah dapat memberi super-admin.
3. [#1783](https://github.com/OpenSID/OpenDK/issues/1783) Pembatasan edit email user hanya di sisi klien.
4. [#1846](https://github.com/OpenSID/OpenDK/issues/1846) Halaman statistik kecamatan mengirim ±180 request HTTP ke API Database Gabungan per tampilan (N+1, tanpa cache, rentan 429).