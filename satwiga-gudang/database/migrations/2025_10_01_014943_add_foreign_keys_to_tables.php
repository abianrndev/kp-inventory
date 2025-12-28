<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Add foreign key untuk barangs -> kategoris
        Schema::table('barangs', function (Blueprint $table) {
            $table->foreign('kategori_id')->references('id')->on('kategoris')->onDelete('cascade');
        });

        // Add foreign key untuk transaksi_barangs
        Schema::table('transaksi_barangs', function (Blueprint $table) {
            $table->foreign('barang_id')->references('id')->on('barangs')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::table('transaksi_barangs', function (Blueprint $table) {
            $table->dropForeign(['barang_id']);
            $table->dropForeign(['user_id']);
        });

        Schema::table('barangs', function (Blueprint $table) {
            $table->dropForeign(['kategori_id']);
        });
    }
};