<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/** Bosh sahifa fonini adminkadan almashtirish kerak bo'lmadi, jadval ishlab turgan bazada qolib ketmasin. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
