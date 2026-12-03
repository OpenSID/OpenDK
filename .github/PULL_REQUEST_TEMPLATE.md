## Deskripsi
<!--- Jelaskan perubahan Anda -->

## Masalah Terkait (Related Issue)
<!--- Proyek ini hanya menerima permintaan penarikan (pull request) terkait dengan (issue) yang masih terbuka -->
<!--- Jika mengusulkan fitur atau perubahan baru, harap diskusikan terlebih dahulu dalam (issue) -->
<!--- Jika memperbaiki bug, harus ada masalah yang menjelaskannya dengan langkah-langkah untuk mereproduksi -->
<!--- WAJIB gunakan kata kunci penutup GitHub (Fixes/Closes/Resolves) + nomor issue,
      BUKAN hanya "#123" atau tautan biasa tanpa kata kunci. Kata kunci ini membuat
      GitHub otomatis menautkan dan menutup issue saat PR di-merge, dan memungkinkan
      perkakas pelacakan bug menemukan commit mana yang memperbaiki bug mana. -->
<!--- Misalnya: 
- Fixes #1 (untuk issue di repo ini)
- Fixes https://github.com/OpenSID/OpenSID/issues/2 (untuk issue di repo lain)
-->
Fixes #

## Asal Bug (Introduced-in)
<!--- Isi HANYA jika PR ini memperbaiki bug: PR atau commit mana yang pertama kali
      memasukkan bug ini? Jika bisa ditelusuri lewat `git blame` atau
      `git log -S"<potongan kode>"`, isi dengan nomor PR atau SHA commit tsb.
      Jika tidak yakin, tulis "tidak diketahui" - jangan dikosongkan.
      Ini membantu tim melihat pola penyebab bug dari waktu ke waktu. -->
Introduced-in:

## Langkah untuk mereproduksi (Steps to Reproduce)
<!--- Jelaskan langkah-langkah yang diperlukan untuk mereproduksi masalah atau bug yang diperbaiki -->
<!--- Misalnya: 
1. Buka halaman utama
2. Klik tombol "Login"
3. Masukkan kredensial yang salah
4. Lihat pesan error yang muncul
-->

## Daftar Periksa (Checklist)
- [ ] Saya telah mematuhi [aturan penulisan script](https://github.com/OpenSID/OpenSID/wiki/Aturan-Penulisan-Script).
- [ ] Saya telah mengikuti [proses review pull request](https://github.com/OpenSID/OpenSID/wiki/proses-review-pull-request).
- [ ] Saya telah mengisi `Fixes #` dengan kata kunci penutup (bukan hanya nomor issue) jika PR ini terkait sebuah issue.
- [ ] Saya telah mengisi `Introduced-in` jika PR ini memperbaiki bug.
- [ ] Untuk refaktor: Deskripsi menyebut file acuan yang diikuti dan alasan memilihnya.
- [ ] Jika PR ini mengubah perintah, alur, atau konvensi, `AGENTS.md` dan `.claude/` sudah diperbarui (atau tidak perlu diperbarui).

## Tangkapan Layar (Screenshot)
<!--- Mohon berikan Tangkapan Layar (Screenshot) untuk mempermudah proses evaluasi -->

## Pull Request bug-fix
<!--- HANYA ISI SECTION INI jika PR ini memperbaiki BANYAK bug sekaligus -->
<!--- Gunakan kata kunci penutup GitHub (Fixes/Closes/Resolves) di depan setiap
      tautan, TANPA komentar HTML, satu per baris - agar GitHub menutup semua
      issue tsb otomatis saat PR di-merge -->
<!--- Contoh BENAR: -->
<!--- Fixes https://github.com/OpenSID/OpenSID/issues/123 -->
<!--- Fixes https://github.com/OpenSID/<repo-lain>/issues/456 -->
<!--- Jika hanya 1 bug, gunakan section "Masalah Terkait" di atas dan biarkan section ini kosong -->