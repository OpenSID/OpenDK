# Build Aset Vite: Admin dan Tema Default

Dokumen ini menjelaskan cara membangun aset CSS dan JS first-party OpenDK dengan Vite. Dibuat untuk Issue #1880 (aset tanpa fingerprint, di-cache 30 hari di Cloudflare dan browser).

Aset dibagi menjadi dua build terpisah, meniru pola OpenKab:

| Build | Untuk | Sumber | Konfigurasi | Hasil build |
|---|---|---|---|---|
| Admin | Layout admin dan dashboard | `resources/css/`, `resources/js/` | `vite.config.js` | `public/build/` |
| Website | Beranda dan halaman tema default | `themes/opendk/default/resources/css/`, `themes/opendk/default/resources/js/` | `themes/opendk/default/vite.config.js` | `themes/opendk/default/public/build/`, disalin ke `public/themes/opendk/default/build/` |

## Prasyarat

- Node.js dan npm. Versi yang diuji: Node v24.9.0, npm 11.6.0.
- Dependensi proyek sudah terpasang: `npm ci`.
- Chromium Playwright untuk tes browser: `npx playwright install chromium`.

## Isi Berkas Sumber

### Admin (`resources/`)

| Berkas | Dipakai di |
|---|---|
| `resources/css/admin-style.css` | `resources/views/layouts/app.blade.php`, `resources/views/layouts/dashboard_template.blade.php` |
| `resources/js/admin.js` | `resources/views/layouts/dashboard_template.blade.php` |
| `resources/js/modal-helper.js` | `resources/views/layouts/app.blade.php`, `resources/views/layouts/dashboard_template.blade.php` |
| `resources/js/upload_images.js` | `resources/views/partials/asset_upload_images.blade.php` |

### Website (`themes/opendk/default/resources/`)

| Berkas | Dipakai di |
|---|---|
| `css/custom.css` | `themes/opendk/default/resources/views/layouts/app.blade.php` |
| `css/slider.css` | `themes/opendk/default/resources/views/layouts/app.blade.php` |
| `css/placeholder-loading.css` | `themes/opendk/default/resources/views/layouts/app.blade.php` |
| `css/desa.css` | `pages/index.blade.php`, `pages/berita/desa.blade.php`, `pages/berita/desa_api.blade.php`, `pages/berita/kategori.blade.php` |
| `js/custom.js` | `themes/opendk/default/resources/views/layouts/app.blade.php` |

## Perintah Build

```bash
# 1. Pasang dependensi (sekali, atau setelah package.json berubah)
npm ci

# 2. Build admin: menghasilkan public/build/
npm run build

# 3. Build tema: menerima nama tema sebagai parameter
#    Hasil di themes/opendk/<tema>/public/build, lalu disalin ke
#    public/themes/opendk/<tema>/build/
npm run build:theme -- default
```

Skrip `scripts/build-theme.mjs` melakukan tiga hal:

1. Memeriksa bahwa `themes/opendk/<tema>/vite.config.js` ada. Jika tidak, skrip berhenti dengan pesan.
2. Menjalankan `vite build` dengan konfigurasi tema itu. Folder output dipaksa ke `themes/opendk/<tema>/public/build`, sehingga konvensi ini hanya ditulis di skrip.
3. Menyalin hasil ke `public/themes/opendk/<tema>/build/`, tempat aset tema dilayani (lihat `Theme::getAssetsPath()` pada paket `hexadog/laravel-themes-manager`). Tanpa salinan ini, manifest tidak ditemukan dan halaman gagal dirender.

Membangun tema lain cukup mengganti nama:

```bash
npm run build:theme -- <nama-tema>
```

## Membuat Tema Baru yang Memakai Build

1. Buat `themes/opendk/<tema>/vite.config.js`, salin dari `themes/opendk/default/vite.config.js`, lalu ganti semua path `themes/opendk/default/` dengan `themes/opendk/<tema>/`.
2. Pindahkan atau salin sumber CSS/JS tema ke `themes/opendk/<tema>/resources/css/` dan `themes/opendk/<tema>/resources/js/`.
3. Jalankan `npm run build:theme -- <tema>`.
4. Ganti `asset()` di layout dan halaman tema menjadi `@vite([...], 'themes/opendk/<tema>/build')`.
5. Commit konfigurasi, sumber, hasil di `themes/opendk/<tema>/public/build/`, dan salinan di `public/themes/opendk/<tema>/build/`.

## Cara Memanggil Aset di Blade

Admin, dengan build default:

```blade
@vite(['resources/css/admin-style.css'])
@vite(['resources/js/modal-helper.js'])
```

Website, dengan argumen build kedua:

```blade
@vite(['themes/opendk/default/resources/css/custom.css'], 'themes/opendk/default/build')
@vite(['themes/opendk/default/resources/js/custom.js'], 'themes/opendk/default/build')
```

Kunci di array harus sama persis dengan kunci `input` di konfigurasi Vite yang bersangkutan. Untuk tema, kunci berawalan `themes/opendk/default/`, karena Vite dijalankan dari root proyek.

## Menambah Aset Baru

1. Letakkan berkas di folder sumber yang sesuai (`resources/` untuk admin, `themes/opendk/default/resources/` untuk website).
2. Tambahkan jalurnya ke `input` di konfigurasi Vite yang sesuai.
3. Jalankan build yang bersangkutan.
4. Panggil dengan `@vite([...])` memakai kunci yang sama dengan `input`.
5. Commit berkas sumber, konfigurasi, dan hasil build bersama-sama.

## Commit Hasil Build

Hasil build di-commit ke repo karena pipeline deploy tidak menjalankan `npm run build`. Yang di-commit:

- `public/build/`
- `themes/opendk/default/public/build/`
- `public/themes/opendk/default/build/`

Jangan mengedit berkas di `public/build/` atau folder `build` secara manual. Ubah sumbernya, lalu jalankan build ulang.

## Verifikasi

Tes yang relevan:

```bash
# Layout, manifest, dan konfigurasi build
DB_PASSWORD=rahasia php vendor/bin/pest tests/Feature/Layout

# Beranda: CSS/JS website dimuat dari build tanpa error JavaScript
DB_PASSWORD=rahasia php vendor/bin/pest tests/Browser/FirstPartyAssetsTest.php
```

Catatan `DB_PASSWORD`: `.env.testing` memakai password yang tidak cocok dengan MySQL lokal pada kondisi saat ini. Pilihan lain adalah memperbaiki `.env.testing` secara lokal, lalu menjalankan tes tanpa variabel tambahan.

Verifikasi cache di edge (setelah rilis yang mengubah `custom.css`):

```bash
curl -sI "https://<domain>/themes/opendk/default/build/assets/custom-<hash>.css" | grep -i cf-cache-status
```

Permintaan pertama harus `MISS`, permintaan berikutnya `HIT`.

## Masalah yang Sering Terjadi

**`Unable to locate file in Vite manifest: <kunci>`**
Build belum dijalankan, atau kunci di Blade tidak sama dengan `input` di konfigurasi. Jalankan `npm run build` (admin) atau `npm run build:theme -- <tema>` (tema), lalu periksa kunci di `manifest.json`.

**Halaman tema tidak memuat CSS, atau manifest tidak ditemukan**
Salinan ke `public/themes/opendk/default/build/` belum ada. Jalankan `npm run build:theme -- default` dari awal, karena skripnya juga melakukan salinan.

**Build website gagal dengan `[lightningcss minify] ... Pseudo-elements like '::before' ...`**
`custom.css` memuat selector tidak valid (`body::-webkit-scrollbar-track :hover`). Konfigurasi website memakai `build.cssMinify: 'esbuild'` agar build tetap berjalan tanpa mengubah isi sumber. Jangan menghapus opsi itu sebelum selector di `custom.css` diperbaiki.

**`Cannot find package 'esbuild'`**
Paket `esbuild` belum terpasang. Jalankan `npm ci`.

**Peringatan `configLoader: 'native'` saat build**
Peringatan dari Vite karena `vite.config.js` memakai sintaks ESM tanpa `"type": "module"` di `package.json`. Ini hanya peringatan dan build tetap berhasil. Tidak perlu tindakan.

**Tes browser gagal dengan `PlaywrightOutdatedException`**
Chromium untuk versi Playwright proyek belum terpasang. Jalankan `npx playwright install chromium`.

## Batasan Saat Ini

- Tema `pandu`, `amara`, `lentera`, dan `buen` belum memakai build ini. Mereka masih memuat `/css/...` dan `/js/...` dari `public/`. Salinan lama di `public/css/` dan `public/js/` harus tetap ada sampai tema-tema itu dimigrasikan.
- Halaman admin belum diuji di browser. Fungsi global dari `modal-helper.js` atau `admin.js` yang dipanggil skrip inline perlu diperiksa.
- `public/css/upload_images.less` tetap dimuat dengan `asset()` dan belum masuk build.
- `public/css/` dan `public/js/` tidak dihapus. Berkas di sana bisa berbeda isinya dari sumber `resources/`.
