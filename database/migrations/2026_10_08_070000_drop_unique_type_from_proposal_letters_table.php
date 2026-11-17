<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DDSDCE can now add extra Invitation/Appointment letters to a proposal
     * (multiple speakers, multiple appointees) on top of the one generated
     * automatically on Accept, so a proposal can no longer be limited to one
     * letter per type.
     */
    public function up(): void
    {
        Schema::table('proposal_letters', function (Blueprint $table) {
            // MySQL needs a replacement index in place before it will let go
            // of the unique index backing the proposal_id foreign key.
            $table->index(['proposal_id', 'type'], 'proposal_letters_proposal_id_type_index');
        });

        Schema::table('proposal_letters', function (Blueprint $table) {
            $table->dropUnique(['proposal_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::table('proposal_letters', function (Blueprint $table) {
            $table->unique(['proposal_id', 'type'], 'proposal_letters_proposal_id_type_unique');
        });

        Schema::table('proposal_letters', function (Blueprint $table) {
            $table->dropIndex('proposal_letters_proposal_id_type_index');
        });
    }
};
