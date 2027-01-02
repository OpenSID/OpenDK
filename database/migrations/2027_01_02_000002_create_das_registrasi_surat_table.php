<?php

/*
 * File ini bagian dari:
 *
 * OpenDK
 *
 * Aplikasi dan source code ini dirilis berdasarkan lisensi GPL V3
 *
 * Hak Cipta 2017 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 *
 * Dengan ini diberikan izin, secara gratis, kepada siapa pun yang mendapatkan salinan
 * dari perangkat lunak ini dan file dokumentasi terkait ("Aplikasi Ini"), untuk diperlakukan
 * tanpa batasan, termasuk hak untuk menggunakan, menyalin, mengubah dan/atau mendistribusikan,
 * asal tunduk pada syarat berikut:
 *
 * Pemberitahuan hak cipta di atas dan pemberitahuan izin ini harus disertakan dalam
 * setiap salinan atau bagian penting Aplikasi Ini. Barang siapa yang menghapus atau menghilangkan
 * pemberitahuan ini melanggar ketentuan lisensi Aplikasi Ini.
 *
 * PERANGKAT LUNAK INI DISEDIAKAN "SEBAGAIMANA ADANYA", TANPA JAMINAN APA PUN, BAIK TERSURAT MAUPUN
 * TERSIRAT. PENULIS ATAU PEMEGANG HAK CIPTA SAMA SEKALI TIDAK BERTANGGUNG JAWAB ATAS KLAIM, KERUSAKAN ATAU
 * KEWAJIBAN APAPUN ATAS PENGGUNAAN ATAU LAINNYA TERKAIT APLIKASI INI.
 *
 * @package    OpenDK
 * @author     Tim Pengembang OpenDesa
 * @copyright  Hak Cipta 2017 - 2024 Perkumpulan Desa Digital Terbuka (https://opendesa.id)
 * @license    http://www.gnu.org/licenses/gpl.html    GPL V3
 * @link       https://github.com/OpenSID/opendk
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('das_registrasi_surat', function (Blueprint $table) {
            $table->increments('id');
            $table->char('desa_id', 13)->index();
            // ID surat/draft di OpenSID, unik per desa
            $table->unsignedBigInteger('id_surat_desa');
            $table->string('judul');
            $table->string('jenis_surat');
            $table->date('tanggal_surat');
            $table->text('keterangan')->nullable();
            // Draft surat (opsional) disimpan di disk private
            $table->string('nama_file')->nullable();
            $table->string('nama_file_asli')->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('ukuran')->nullable();
            // menunggu, disetujui, ditolak
            $table->string('status', 16)->default('menunggu')->index();
            $table->string('nomor_registrasi', 32)->nullable();
            $table->smallInteger('tahun')->nullable()->index();
            $table->unsignedInteger('urutan')->nullable();
            $table->text('alasan_tolak')->nullable();
            $table->unsignedBigInteger('diproses_oleh')->nullable();
            $table->dateTime('diproses_pada')->nullable();
            $table->timestamps();

            $table->unique(['desa_id', 'id_surat_desa']);
            // Satu urutan nomor per tahun untuk seluruh desa di kecamatan
            $table->unique(['tahun', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('das_registrasi_surat');
    }
};
