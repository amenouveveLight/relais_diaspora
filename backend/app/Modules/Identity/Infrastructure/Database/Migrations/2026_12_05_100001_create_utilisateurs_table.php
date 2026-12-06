<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utilisateurs', function (Blueprint $table) {
            $table->id('id_utilisateur');
            $table->string('nom', 100);
            $table->string('pseudonyme', 40)->unique();
            $table->string('email', 255)->unique();
            $table->string('telephone', 30);
            $table->string('mot_de_passe', 255);
            $table->string('role', 20);
            $table->string('statut', 20)->default('ACTIF');
            $table->timestampTz('politique_acceptee_le');
            $table->timestampTz('supprime_le')->nullable();
            $table->timestampTz('date_creation')->useCurrent();
        });

        DB::statement("ALTER TABLE utilisateurs ADD CONSTRAINT utilisateurs_role_check CHECK (role IN ('CLIENT','INTERVENANT','RESPONSABLE','ADMINISTRATEUR'))");
        DB::statement("ALTER TABLE utilisateurs ADD CONSTRAINT utilisateurs_statut_check CHECK (statut IN ('ACTIF','EN_ATTENTE','RESTREINT','SUPPRIME'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('utilisateurs');
    }
};
