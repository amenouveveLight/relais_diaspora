<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detections', function (Blueprint $table) {
            $table->id('id_detection');
            $table->foreignId('utilisateur_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->string('type_contenu', 50);
            $table->unsignedBigInteger('contenu_id')->nullable();
            $table->string('type_detection', 50);
            $table->integer('score');
            $table->text('texte_original');
            $table->text('texte_normalise');
            $table->json('detections');
            $table->string('decision', 50);
            $table->timestampTz('date_detection')->useCurrent();

            $table->index(['utilisateur_id', 'date_detection']);
            $table->index('type_detection');
            $table->index('decision');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detections');
    }
};
