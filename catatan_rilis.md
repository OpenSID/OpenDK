Di rilis versi v2701.0.0 di versi ini terdapat perbaikan cache API, penambahan menu untuk layanan dan perbaikan lain yang diminta Komunitas.

Terimakasih [isi disini] yang telah berkontribusi langsung mengembangkan aplikasi OpenDK.


#### FITUR

1. [#1878](https://github.com/OpenSID/OpenDK/issues/1878) feat(tema): pengaturan tema lewat config.json.
2. [#1883](https://github.com/OpenSID/OpenDK/issues/1883) Identitas versi build (commit, waktu build, versi aset) di Info Sistem dan diagnosis cache untuk admin.
3. [#1415](https://github.com/OpenSID/OpenDK/issues/1415) fix(ppid): perbaikan review PR #1466 dan temuan keamanan dokumen PPID.

#### BUG

1. [#1882](https://github.com/OpenSID/OpenDK/issues/1882) Fix: Invalidasi cache API belum mencakup FAQ, kategori, statistik penduduk, dan desa; tambah perintah `cache:clear-api` sebagai pengganti flush total saat deploy.
2. [#1889](https://github.com/OpenSID/OpenDK/issues/1889) fix: hapus endpoint publik DELETE cache API frontend.

#### TEKNIS

1. [#1843](https://github.com/OpenSID/OpenDK/issues/1843) Penyesuaian perbaikan Dependabot Alert.
2. [#1858](https://github.com/OpenSID/OpenDK/issues/1858) Refactor: ganti $request->get() dengan $request->input().
3. [#1880](https://github.com/OpenSID/OpenDK/issues/1880) Aset first-party (admin dan tema publik) tanpa fingerprint, di-cache 30 hari; tanpa langkah build aset.

#### KEAMANAN

1. [#1861](https://github.com/OpenSID/OpenDK/issues/1861) [Security] Reflected XSS lewat slug pada halaman detail galeri (galeri/detail/{slug}).
2. [#1862](https://github.com/OpenSID/OpenDK/issues/1862) fix(galeri): encode slug album dari URL sebelum dipakai di JavaScript.
3. [#1864](https://github.com/OpenSID/OpenDK/issues/1864) fix(komplain): tampilkan isi laporan publik sebagai teks.
4. [#1863](https://github.com/OpenSID/OpenDK/issues/1863) fix(potensi): encode id dari URL sebelum dipakai di JavaScript.
5. [#1865](https://github.com/OpenSID/OpenDK/issues/1865) [Security] Output HTML konten admin (artikel, event, widget) tanpa sanitasi.
6. [#1866](https://github.com/OpenSID/OpenDK/issues/1866) fix(helper): iframe hanya untuk embed dari host terpercaya.
7. [#1868](https://github.com/OpenSID/OpenDK/issues/1868) [Security] Script CDN tanpa SRI, termasuk minibarjs@latest.
8. [#1867](https://github.com/OpenSID/OpenDK/issues/1867) fix(profil): escape data desa dengan Js::from di halaman letak geografis.
9. [#1881](https://github.com/OpenSID/OpenDK/issues/1881) Fix: Cache API menumpuk entri kedaluwarsa dan kunci cache dari parameter bebas.