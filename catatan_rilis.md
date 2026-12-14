Di rilis versi v2612.0.1 di versi ini terdapat modul komentar pada artikel dan perbaikan lain yang diminta Komunitas.

Terimakasih [isi disini] yang telah berkontribusi langsung mengembangkan aplikasi OpenDK.


#### FITUR

#### BUG

1. [#1815](https://github.com/OpenSID/OpenDK/issues/1815) Dashboard admin 504 saat tabel visitors besar.
2. [#1817](https://github.com/OpenSID/OpenDK/issues/1817) Halaman Statistik Pengunjung (counter) sangat lambat: tabel visitors tanpa index.
3. [#1819](https://github.com/OpenSID/OpenDK/issues/1819) Label salah di Pengaturan Jenis Penyakit dan Tipe Regulasi.
4. [#1820](https://github.com/OpenSID/OpenDK/issues/1820) Halaman Visi dan Misi di website menampilkan tulisan "null" jika Visi/Misi belum diisi.
5. [#1821](https://github.com/OpenSID/OpenDK/issues/1821) Pesan validasi Event dan FAQ memakai label form.
6. [#1822](https://github.com/OpenSID/OpenDK/issues/1822) Tabel DataTables FAQ, Prosedur, dan Regulasi masih berbahasa Inggris.
7. [#1824](https://github.com/OpenSID/OpenDK/issues/1824) Tambah Slide tanpa gambar hanya menampilkan "Gagal!! Slide gagal ditambah!" tanpa menyebut penyebabnya.
8. [#1825](https://github.com/OpenSID/OpenDK/issues/1825) kunci versi FilePond dari unpkg agar logo Media Terkait bisa diunggah.
9. [#1833](https://github.com/OpenSID/OpenDK/issues/1833) Fix: pisahkan nama kategori Potensi dari ikon judul.
10. [#1857](https://github.com/OpenSID/OpenDK/issues/1857) Sinkronisasi Penduduk dari OpenSID Database Gabungan Gagal Diam-diam.
11. [#1834](https://github.com/OpenSID/OpenDK/issues/1834) fix(potensi): hapus data tidak lagi dilaporkan gagal karena berkas gambar.
12. [#1836](https://github.com/OpenSID/OpenDK/issues/1836) Fix: Hapus Prosedur menampilkan pesan "Prosedur berhasil disimpan!".
13. [#1838](https://github.com/OpenSID/OpenDK/issues/1838) fix(galeri): hapus isian Tipe Media ganda pada form galeri.
14. [#1839](https://github.com/OpenSID/OpenDK/issues/1839) fix(menu): perbaiki typo teks konfirmasi aktifkan/nonaktifkan menu.
15. [#1849](https://github.com/OpenSID/OpenDK/issues/1849) Fix: Menu Proses di Media Terkait terpotong tabel.
16. [#1851](https://github.com/OpenSID/OpenDK/issues/1851) BUG: daftar COA mencampur akun belanja dan pembiayaan di bawah Pendapatan.
17. [#1852](https://github.com/OpenSID/OpenDK/issues/1852) fix(jabatan): tombol tambah di Data Jabatan memakai create_url.


#### TEKNIS

1. [#1843](https://github.com/OpenSID/OpenDK/issues/1843) Penyesuaian perbaikan Dependabot Alert.
2. [#1858](https://github.com/OpenSID/OpenDK/issues/1858) Refactor: ganti $request->get() dengan $request->input().

#### KEAMANAN

1. [#1846](https://github.com/OpenSID/OpenDK/issues/1846) Halaman statistik kecamatan mengirim ±180 request HTTP ke API Database Gabungan per tampilan (N+1, tanpa cache, rentan 429).