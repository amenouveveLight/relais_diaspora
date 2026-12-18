<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etapes_mission', function (Blueprint $table) {
            $table->id('id_etape');
            $table->foreignId('mission_id')->constrained('missions', 'id_mission')->cascadeOnDelete();
            $table->foreignId('acteur_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->string('statut', 20);
            $table->text('description')->nullable();
            $table->timestampTz('date_creation')->useCurrent();

            $table->index(['mission_id', 'date_creation']);
        });

        DB::statement("ALTER TABLE etapes_mission ADD CONSTRAINT etapes_mission_statut_check CHECK (statut IN ('ATTRIBUEE','EN_COURS','PREUVE_DEPOSEE','EN_ROUTE','LIVREE','CONFIRMEE','ANNULEE'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('etapes_mission');
    }
};
