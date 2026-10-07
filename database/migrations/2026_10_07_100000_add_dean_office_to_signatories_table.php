<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE signatories MODIFY office ENUM('DDSDCE', 'DDAA', 'Dean') NOT NULL");
    }

    public function down(): void
    {
        DB::table('signatories')->where('office', 'Dean')->delete();
        DB::statement("ALTER TABLE signatories MODIFY office ENUM('DDSDCE', 'DDAA') NOT NULL");
    }
};
