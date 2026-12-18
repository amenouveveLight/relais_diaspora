<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recidives_utilisateurs', function (Blueprint $table) {
            $table->id('id_recedive');
            $table->foreignId('utilisateur_id')->unique()->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->integer('compteur_detections')->default(0);
            $table->timestampTz('derniere_detection')->nullable();
            $table->boolean('restreint')->default(false);
            $table->timestampTz('date_restriction')->nullable();
            $table->foreignId('restreint_par')->nullable()->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();

            $table->index('restreint');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recidives_utilisateurs');
    }
};
