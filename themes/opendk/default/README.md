# Tema Default OpenDK

Tema bawaan OpenDK. Folder ini juga menjadi contoh cara mendeklarasikan dan memakai pengaturan tema (`config.json`).

## Pengaturan tema (`config.json`)

File `config.json` mendeklarasikan opsi yang bisa diatur admin dari menu **Pengaturan > Tema**. Isinya juga menjadi **nilai default** tiap opsi. Admin tidak bisa membuat opsi baru dari panel; opsi hanya datang dari file ini.

### Format

`config.json` berupa JSON array. Setiap elemen adalah satu opsi:

```json
[
    {
        "judul": "Warna Utama",
        "key": "warna_utama",
        "value": "#3c8dbc",
        "type": "color-picker",
        "keterangan": "Warna utama untuk navigasi dan tombol.",
        "options": null,
        "readonly": false,
        "group": "Tampilan"
    }
]
```

| Field | Wajib | Keterangan |
|---|---|---|
| `key` | ya | Nama unik dalam satu tema. Huruf kecil, angka, dan `_`. Dipakai saat memanggil nilai. |
| `judul` | ya | Label di form pengaturan. |
| `type` | ya | Jenis input (lihat tabel jenis di bawah). |
| `value` | ya | Nilai default. Dipakai sampai admin menyimpan nilai sendiri. |
| `keterangan` | tidak | Teks bantuan di bawah input. |
| `options` | untuk `select` | Pilihan dalam bentuk `{"kunci": "Label"}`. `value` harus salah satu kunci di sini. |
| `attributes` | tidak | Untuk `input-number`: `min`, `max`, `step`. |
| `readonly` | tidak | `true` menampilkan opsi tanpa bisa diubah. |
| `group` | tidak | Nama kelompok di form. Jika kosong, dipakai `Umum`. |

### Jenis input (`type`)

| `type` | Input di form | Validasi saat simpan |
|---|---|---|
| `input-text` | Teks | Maksimal 255 karakter |
| `input-number` | Angka | Angka, dibatasi `min` dan `max` dari `attributes` |
| `input-email` | Email | Format email |
| `color-picker` | Pemilih warna | Kode heksa 6 digit, misalnya `#3c8dbc` |
| `select` | Pilihan | Hanya kunci yang ada di `options` |
| `unggah` | Berkas gambar | jpg, jpeg, png, gif, atau webp. Maksimal 2 MB |

Jenis di luar tabel ini dilewati dan dicatat di log. Key ganda juga dilewati; yang dipakai hanya kejadian pertama.

### Aturan tambahan

- Jika `config.json` tidak bisa dibaca (bukan JSON valid), halaman pengaturan menampilkan pesan galat. Situs publik tetap tampil dengan nilai default.
- Tema tanpa `config.json` tetap berfungsi. Halaman pengaturannya menampilkan "Tema ini tidak memiliki pengaturan".
- Pemindaian ulang tema (tombol Pindai) tidak menghapus nilai yang sudah disimpan admin.
- Nilai disimpan per instalasi dan per tema. Mengganti tema tidak mengubah nilai tema lain.
- Nilai hanya berpengaruh saat tema tersebut aktif.

## Memanggil nilai di Blade tema

Gunakan helper `theme_option($key, $default)`:

- `$key`: nilai `key` dari `config.json`.
- `$default`: nilai cadangan jika kunci tidak dideklarasikan atau tema tidak aktif. Opsional, default `null`.

Urutan pencarian nilai: nilai yang disimpan admin, lalu `value` di `config.json`, lalu `$default`.

### Contoh warna

```blade
<style>
    :root {
        --warna-utama: {{ theme_option('warna_utama', '#3c8dbc') }};
    }
</style>
```

### Contoh logo (jenis `unggah`)

Nilai `unggah` berupa path relatif di disk `public`. Gunakan `asset('storage/...')`, dan pastikan `php artisan storage:link` sudah dijalankan.

```blade
@if (theme_option('logo_situs'))
    <img src="{{ asset('storage/' . theme_option('logo_situs')) }}" alt="Logo">
@endif
```

### Contoh email dan angka

```blade
<a href="mailto:{{ theme_option('email_kontak') }}">{{ theme_option('email_kontak') }}</a>

<span>Menampilkan {{ theme_option('jumlah_item', 6) }} item</span>
```

### Catatan untuk pengembang

- Nilai dibaca sekali per request dan di-memoize. Tidak perlu memanggil ulang untuk kunci yang sama di satu halaman.
- Kosongkan `value` untuk jenis `unggah` jika tidak ingin logo bawaan. `theme_option()` akan mengembalikan `''`.
- Jangan mengakses kolom `options` langsung dari tabel tema. Gunakan `theme_option()`.

## Opsi di tema default

| `key` | Jenis | Default | Pemakaian |
|---|---|---|---|
| `warna_utama` | `color-picker` | `#3c8dbc` | Warna utama navigasi dan tombol |
| `logo_situs` | `unggah` | kosong | Logo di header. Kosong memakai logo bawaan |
| `email_kontak` | `input-email` | kosong | Email kontak di footer |

Catatan: pada rilis ini, view bawaan tema default belum memanggil `theme_option()`. Opsi di atas sudah bisa diatur dari panel dan tersimpan, tetapi perlu dipasang ke view tema bila ingin langsung terlihat di situs.
