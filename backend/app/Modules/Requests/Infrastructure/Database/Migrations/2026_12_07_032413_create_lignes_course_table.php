<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lignes_course', function (Blueprint $table) {
            $table->id('id_ligne');
            $table->foreignId('demande_id')->constrained('demandes', 'id_demande')->restrictOnDelete();
            $table->string('libelle', 150);
            $table->integer('quantite');
            $table->unsignedBigInteger('prix_max')->nullable();

            $table->index('demande_id');
        });

        DB::statement('ALTER TABLE lignes_course ADD CONSTRAINT lignes_course_quantite_positive CHECK (quantite > 0)');
        DB::statement('ALTER TABLE lignes_course ADD CONSTRAINT lignes_course_prix_positif CHECK (prix_max IS NULL OR prix_max > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_course');
    }
};
