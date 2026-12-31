<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Mengisi data default PPID (pengaturan dan jenis dokumen).
 *
 * Deploy produksi hanya menjalankan `migrate`, sehingga data default perlu ikut lewat migrasi.
 * insertOrIgnore hanya menambah baris yang belum ada: baris yang sudah diubah admin tidak
 * ditimpa, dan baris yang pernah dihapus (soft delete) tidak dihidupkan kembali.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('das_ppid_pengaturan')->insertOrIgnore([
            [
                'kunci' => 'banner',
                'nilai' => json_encode('default-ppid-banner.jpg'),
                'keterangan' => 'Banner PPID',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'memperoleh_informasi',
                'nilai' => json_encode([
                    'Mengambil informasi di kantor desa (hardcopy)',
                    'Dikirim melalui email',
                    'Melalui Whatsapp pengguna (Softcopy)',
                ]),
                'keterangan' => 'Opsi memperoleh informasi',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'alasan_keberatan',
                'nilai' => json_encode([
                    'Permohonan Informasi ditolak',
                    'Informasi berkala tidak tersedia',
                    'Permintaan informasi ditanggapi tidak sebagaimana yang diminta',
                    'Permintaan informasi tidak dipenuhi',
                    'Biaya yang dikenakan tidak wajar',
                    'Informasi disampaikan melebihi jangka waktu yang ditentukan',
                ]),
                'keterangan' => 'Opsi pemohonan keberatan',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'salinan_informasi',
                'nilai' => json_encode([
                    'Mengambil Langsung',
                    'Email',
                    'Faksimili',
                    'Kurir',
                    'Pos',
                ]),
                'keterangan' => 'Opsi salinan informasi',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        DB::table('das_ppid_jenis_dokumen')->insertOrIgnore([
            ['slug' => 'berkala', 'nama' => 'Berkala', 'urutan' => 1, 'status' => 'aktif', 'is_kunci' => false, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'serta_merta', 'nama' => 'Serta Merta', 'urutan' => 2, 'status' => 'aktif', 'is_kunci' => false, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'setiap_saat', 'nama' => 'Setiap Saat', 'urutan' => 3, 'status' => 'aktif', 'is_kunci' => false, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Data default dibiarkan: menghapusnya bisa menghilangkan perubahan admin.
     */
    public function down(): void
    {
        //
    }
};
