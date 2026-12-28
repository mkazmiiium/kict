<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            // Address the notice is sent to. Pre-filled from the student's
            // email on file, but editable (missing or alternative address).
            $table->string('email')->nullable()->after('student_id');
        });
    }

    public function down(): void
    {
        Schema::table('disciplinary_records', function (Blueprint $table) {
            $table->dropColumn('email');
        });
    }
};
