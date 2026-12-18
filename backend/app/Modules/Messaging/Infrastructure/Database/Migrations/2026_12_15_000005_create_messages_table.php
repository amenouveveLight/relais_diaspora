<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id('id_message');
            $table->foreignId('demande_id')->constrained('demandes', 'id_demande')->cascadeOnDelete();
            $table->foreignId('auteur_id')->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->text('texte');
            $table->timestampTz('date_creation')->useCurrent();

            $table->index(['demande_id', 'date_creation']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
