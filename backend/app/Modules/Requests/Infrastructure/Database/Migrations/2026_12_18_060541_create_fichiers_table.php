<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fichiers', function (Blueprint $table) {
            $table->id('id_fichier');
            $table->foreignId('etape_id')->nullable()->constrained('etapes_mission', 'id_etape')->cascadeOnDelete();
            $table->foreignId('offre_id')->nullable()->constrained('offres', 'id_offre')->cascadeOnDelete();
            $table->foreignId('profil_id')->nullable()->constrained('profils_intervenant', 'id_profil')->cascadeOnDelete();
            $table->string('usage', 20);
            $table->string('type_mime', 100);
            $table->integer('taille');
            $table->string('empreinte', 64);
            $table->string('nom_stockage', 255);
            $table->foreignId('depose_par')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->timestampTz('date_depot')->useCurrent();

            $table->index(['etape_id', 'date_depot']);
            $table->index(['offre_id', 'date_depot']);
            $table->index(['profil_id', 'date_depot']);
            $table->unique('empreinte');
        });

        DB::statement("ALTER TABLE fichiers ADD CONSTRAINT fichiers_usage_check CHECK (usage IN ('PREUVE','DEVIS','PIECE','RECEPU'))");
        DB::statement('ALTER TABLE fichiers ADD CONSTRAINT fichiers_taille_check CHECK (taille > 0)');
        DB::statement('ALTER TABLE fichiers ADD CONSTRAINT fichiers_proprietaire_check CHECK (
            (etape_id IS NOT NULL AND offre_id IS NULL AND profil_id IS NULL) OR
            (etape_id IS NULL AND offre_id IS NOT NULL AND profil_id IS NULL) OR
            (etape_id IS NULL AND offre_id IS NULL AND profil_id IS NOT NULL)
        )');
    }

    public function down(): void
    {
        Schema::dropIfExists('fichiers');
    }
};
