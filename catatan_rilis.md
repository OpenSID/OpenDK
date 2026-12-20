Di rilis versi v2612.0.1 di versi ini terdapat modul komentar pada artikel dan perbaikan lain yang diminta Komunitas.

Terimakasih [isi disini] yang telah berkontribusi langsung mengembangkan aplikasi OpenDK.


#### FITUR

#### BUG

1. [#1861](https://github.com/OpenSID/OpenDK/issues/1861) [Security] Reflected XSS lewat slug pada halaman detail galeri (galeri/detail/{slug}).
2. [#1862](https://github.com/OpenSID/OpenDK/issues/1862) fix(galeri): encode slug album dari URL sebelum dipakai di JavaScript.
3. [#1864](https://github.com/OpenSID/OpenDK/issues/1864) fix(komplain): tampilkan isi laporan publik sebagai teks.
4. [#1863](https://github.com/OpenSID/OpenDK/issues/1863) fix(potensi): encode id dari URL sebelum dipakai di JavaScript.

#### TEKNIS

1. [#1843](https://github.com/OpenSID/OpenDK/issues/1843) Penyesuaian perbaikan Dependabot Alert.
2. [#1858](https://github.com/OpenSID/OpenDK/issues/1858) Refactor: ganti $request->get() dengan $request->input().

#### KEAMANAN

1. [#1846](https://github.com/OpenSID/OpenDK/issues/1846) Halaman statistik kecamatan mengirim ±180 request HTTP ke API Database Gabungan per tampilan (N+1, tanpa cache, rentan 429).