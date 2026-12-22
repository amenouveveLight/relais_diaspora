<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id('id_paiement');
            $table->foreignId('mission_id')->constrained('missions', 'id_mission')->restrictOnDelete();
            $table->foreignId('client_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->string('statut', 20)->default('INITIE');
            $table->unsignedInteger('montant_fcfa');
            $table->string('cle_idempotence', 255)->unique();
            $table->string('psp_transaction_id', 255)->nullable();
            $table->timestampTz('initie_le')->useCurrent();
            $table->timestampTz('versement_envoye_le')->nullable();
            $table->timestampTz('cloture_le')->nullable();

            $table->index('mission_id');
            $table->index('client_id');
            $table->index('statut');
            $table->index('cle_idempotence');
        });

        DB::statement("ALTER TABLE paiements ADD CONSTRAINT paiements_statut_check CHECK (statut IN ('INITIE','ATTENTE_FONDS','SEQUESTRE','VERSEMENT_ENVOYE','ATTENTE_CONFIRMATION','CLOTURE','LITIGE','REMBOURSE','ECHEC'))");
        DB::statement('ALTER TABLE paiements ADD CONSTRAINT paiements_montant_check CHECK (montant_fcfa > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
    }
};
