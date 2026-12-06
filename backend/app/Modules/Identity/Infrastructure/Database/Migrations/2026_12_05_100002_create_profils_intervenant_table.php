<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profils_intervenant', function (Blueprint $table) {
            $table->id('id_profil');
            $table->foreignId('utilisateur_id')->unique()
                ->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->string('type_intervenant', 20);
            $table->string('statut_validation', 20)->default('EN_ATTENTE');
            $table->foreignId('valide_par')->nullable()
                ->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->timestampTz('valide_le')->nullable();
        });

        DB::statement("ALTER TABLE profils_intervenant ADD CONSTRAINT profils_intervenant_type_check CHECK (type_intervenant IN ('LIVREUR','PRESTATAIRE','GARDIEN'))");
        DB::statement("ALTER TABLE profils_intervenant ADD CONSTRAINT profils_intervenant_statut_check CHECK (statut_validation IN ('EN_ATTENTE','VALIDE','REFUSE'))");
        DB::statement("ALTER TABLE profils_intervenant ADD CONSTRAINT profils_intervenant_validation_check CHECK ((statut_validation = 'EN_ATTENTE' AND valide_par IS NULL AND valide_le IS NULL) OR (statut_validation <> 'EN_ATTENTE' AND valide_par IS NOT NULL AND valide_le IS NOT NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('profils_intervenant');
    }
};
