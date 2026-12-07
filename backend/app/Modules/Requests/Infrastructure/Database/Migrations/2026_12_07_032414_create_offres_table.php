<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offres', function (Blueprint $table) {
            $table->id('id_offre');
            $table->foreignId('demande_id')->constrained('demandes', 'id_demande')->restrictOnDelete();
            $table->foreignId('intervenant_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->text('proposition');
            $table->unsignedBigInteger('montant');
            $table->integer('delai_jours');
            $table->string('statut', 20)->default('EN_ATTENTE');
            $table->timestampTz('date_creation')->useCurrent();

            $table->unique(['demande_id', 'intervenant_id']);
            $table->index('intervenant_id');
        });

        DB::statement("ALTER TABLE offres ADD CONSTRAINT offres_statut_check CHECK (statut IN ('EN_ATTENTE','RETENUE','REFUSEE','RETIREE'))");
        DB::statement('ALTER TABLE offres ADD CONSTRAINT offres_montant_positif CHECK (montant > 0)');
        DB::statement('ALTER TABLE offres ADD CONSTRAINT offres_delai_positif CHECK (delai_jours > 0)');
        DB::statement("CREATE UNIQUE INDEX offres_une_seule_retenue ON offres (demande_id) WHERE statut = 'RETENUE'");
    }

    public function down(): void
    {
        Schema::dropIfExists('offres');
    }
};
