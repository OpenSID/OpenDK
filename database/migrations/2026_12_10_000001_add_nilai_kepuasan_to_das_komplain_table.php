<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('das_komplain', function (Blueprint $table) {
            if (! Schema::hasColumn('das_komplain', 'nilai_kepuasan')) {
                $table->unsignedTinyInteger('nilai_kepuasan')->nullable()->after('status')
                    ->comment('Penilaian kepuasan masyarakat (1-5) untuk komplain berstatus SELESAI');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('das_komplain', function (Blueprint $table) {
            if (Schema::hasColumn('das_komplain', 'nilai_kepuasan')) {
                $table->dropColumn('nilai_kepuasan');
            }
        });
    }
};
