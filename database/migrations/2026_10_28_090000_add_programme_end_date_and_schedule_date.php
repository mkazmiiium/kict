<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Programmes can run over several days: `programme_date` stays as the
     * start date, `programme_end_date` is left null for a one-day programme,
     * and each agenda row records which programme day it belongs to.
     */
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->date('programme_end_date')->nullable()->after('programme_date');
        });

        Schema::table('proposal_schedule_items', function (Blueprint $table) {
            $table->date('date')->nullable()->after('proposal_id');
        });
    }

    public function down(): void
    {
        Schema::table('proposal_schedule_items', function (Blueprint $table) {
            $table->dropColumn('date');
        });

        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn('programme_end_date');
        });
    }
};
