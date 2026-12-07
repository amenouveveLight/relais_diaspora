<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demandes', function (Blueprint $table) {
            $table->id('id_demande');
            $table->foreignId('demandeur_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('titre', 150);
            $table->text('description');
            $table->string('lieu', 255);
            $table->unsignedBigInteger('budget_max')->nullable();
            $table->date('delai_souhaite')->nullable();
            $table->jsonb('details')->nullable();
            $table->text('adresse_precise')->nullable();
            $table->string('statut', 20)->default('PUBLIEE');
            $table->timestampTz('date_creation')->useCurrent();

            $table->index(['statut', 'type']);
            $table->index('demandeur_id');
        });

        DB::statement("ALTER TABLE demandes ADD CONSTRAINT demandes_type_check CHECK (type IN ('COURSE','SERVICE','MAISON','CONSTRUCTION'))");
        DB::statement("ALTER TABLE demandes ADD CONSTRAINT demandes_statut_check CHECK (statut IN ('PUBLIEE','ATTRIBUEE','ANNULEE'))");
        DB::statement('ALTER TABLE demandes ADD CONSTRAINT demandes_budget_positif CHECK (budget_max IS NULL OR budget_max > 0)');
        DB::statement("ALTER TABLE demandes ADD CONSTRAINT demandes_course_budget CHECK (type <> 'COURSE' OR budget_max IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('demandes');
    }
};
