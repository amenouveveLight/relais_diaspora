<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transitions_demandes_offres', function (Blueprint $table) {
            $table->id('id_transition');
            $table->foreignId('demande_id')->nullable()->constrained('demandes', 'id_demande')->nullOnDelete();
            $table->foreignId('offre_id')->nullable()->constrained('offres', 'id_offre')->nullOnDelete();
            $table->string('ancien_statut')->nullable();
            $table->string('nouveau_statut');
            $table->foreignId('acteur_id')->nullable()->constrained('utilisateurs', 'id_utilisateur')->nullOnDelete();
            $table->enum('acteur_type', ['CLIENT', 'INTERVENANT', 'RESPONSABLE', 'ADMINISTRATEUR', 'SYSTEME']);
            $table->string('motif_code')->nullable();
            $table->timestampTz('date_creation')->useCurrent();
            $table->timestampTz('updated_at')->nullable();

            $table->index(['demande_id', 'date_creation']);
            $table->index(['offre_id', 'date_creation']);
        });

        // CHECK : exactement une des deux clés étrangères non nulle
        DB::statement("
            ALTER TABLE transitions_demandes_offres
            ADD CONSTRAINT transitions_fk_check
            CHECK (
                (demande_id IS NOT NULL AND offre_id IS NULL) OR
                (demande_id IS NULL AND offre_id IS NOT NULL)
            )
        ");

        // CHECK : acteur_type = 'SYSTEME' si et seulement si acteur_id est nul
        DB::statement("
            ALTER TABLE transitions_demandes_offres
            ADD CONSTRAINT transitions_acteur_check
            CHECK (
                (acteur_type = 'SYSTEME' AND acteur_id IS NULL) OR
                (acteur_type <> 'SYSTEME' AND acteur_id IS NOT NULL)
            )
        ");

        // CHECK : motif_code dans une liste de codes autorisés
        DB::statement("
            ALTER TABLE transitions_demandes_offres
            ADD CONSTRAINT transitions_motif_check
            CHECK (
                motif_code IS NULL OR
                motif_code IN (
                    'ANNULATION_CLIENT',
                    'ANNULATION_INTERVENANT',
                    'ANNULATION_RESPONSABLE',
                    'RETRAIT_INTERVENANT',
                    'CHOIX_OFFRE',
                    'ACCEPTATION_OFFRE',
                    'REFUS_OFFRE'
                )
            )
        ");

        // Déclencheur PostgreSQL : refuse DELETE
        DB::unprepared("
            CREATE OR REPLACE FUNCTION transitions_prevent_delete()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'DELETE interdit sur la table transitions_demandes_offres';
            END;
            $$ LANGUAGE plpgsql;
        ");

        DB::unprepared("
            CREATE TRIGGER transitions_delete_trigger
            BEFORE DELETE ON transitions_demandes_offres
            FOR EACH ROW EXECUTE FUNCTION transitions_prevent_delete();
        ");

        // Déclencheur PostgreSQL : refuse UPDATE
        DB::unprepared("
            CREATE OR REPLACE FUNCTION transitions_prevent_update()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'UPDATE interdit sur la table transitions_demandes_offres';
            END;
            $$ LANGUAGE plpgsql;
        ");

        DB::unprepared("
            CREATE TRIGGER transitions_update_trigger
            BEFORE UPDATE ON transitions_demandes_offres
            FOR EACH ROW EXECUTE FUNCTION transitions_prevent_update();
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP TRIGGER IF EXISTS transitions_delete_trigger ON transitions_demandes_offres");
        DB::unprepared("DROP TRIGGER IF EXISTS transitions_update_trigger ON transitions_demandes_offres");
        DB::unprepared("DROP FUNCTION IF EXISTS transitions_prevent_delete()");
        DB::unprepared("DROP FUNCTION IF EXISTS transitions_prevent_update()");

        Schema::dropIfExists('transitions_demandes_offres');
    }
};
