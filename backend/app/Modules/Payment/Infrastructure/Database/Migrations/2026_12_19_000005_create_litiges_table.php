<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('litiges', function (Blueprint $table) {
            $table->id('id_litige');
            $table->foreignId('paiement_id')->constrained('paiements', 'id_paiement')->restrictOnDelete();
            $table->string('statut', 20)->default('OUVERT');
            $table->text('motif')->nullable();
            $table->foreignId('decide_par')->nullable()->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->timestampTz('ouvert_le')->useCurrent();
            $table->timestampTz('decide_le')->nullable();

            $table->index('paiement_id');
            $table->index('statut');
        });

        DB::statement("ALTER TABLE litiges ADD CONSTRAINT litiges_statut_check CHECK (statut IN ('OUVERT','RESOLU'))");

        // Index unique partiel : un seul litige ouvert par paiement
        DB::statement("CREATE UNIQUE INDEX litiges_unique_ouvert_par_paiement ON litiges (paiement_id) WHERE statut = 'OUVERT'");
    }

    public function down(): void
    {
        Schema::dropIfExists('litiges');
    }
};
