<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposal_letters', function (Blueprint $table) {
            $table->json('content')->nullable()->after('body_text');
        });
    }

    public function down(): void
    {
        Schema::table('proposal_letters', function (Blueprint $table) {
            $table->dropColumn('content');
        });
    }
};
