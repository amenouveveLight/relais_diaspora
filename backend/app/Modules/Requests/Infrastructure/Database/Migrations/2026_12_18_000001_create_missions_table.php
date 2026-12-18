<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('missions', function (Blueprint $table) {
            $table->id('id_mission');
            $table->foreignId('demande_id')->unique()->constrained('demandes', 'id_demande')->restrictOnDelete();
            $table->foreignId('offre_id')->unique()->constrained('offres', 'id_offre')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->foreignId('intervenant_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->string('statut', 20)->default('ATTRIBUEE');
            $table->string('code_remise_hash', 255)->nullable();
            $table->timestampTz('code_remise_consomme_le')->nullable();
            $table->timestampTz('date_creation')->useCurrent();
            $table->timestampTz('date_modification')->nullable();
            $table->timestampTz('date_debut')->nullable();
            $table->timestampTz('date_cloture')->nullable();

            $table->index('client_id');
            $table->index('intervenant_id');
            $table->index('statut');
        });

        DB::statement("ALTER TABLE missions ADD CONSTRAINT missions_statut_check CHECK (statut IN ('ATTRIBUEE','EN_COURS','PREUVE_DEPOSEE','EN_ROUTE','LIVREE','CONFIRMEE','ANNULEE'))");
        DB::statement('ALTER TABLE missions ADD CONSTRAINT missions_code_remise_consomme_check CHECK (code_remise_consomme_le IS NULL OR code_remise_hash IS NOT NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('missions');
    }
};
