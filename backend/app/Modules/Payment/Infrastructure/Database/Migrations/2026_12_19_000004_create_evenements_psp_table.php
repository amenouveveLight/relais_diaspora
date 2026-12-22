<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evenements_psp', function (Blueprint $table) {
            $table->id('id_evenement');
            $table->string('event_id', 255)->unique();
            $table->string('type_evenement', 50);
            $table->json('payload');
            $table->timestampTz('recu_le')->useCurrent();

            $table->index('event_id');
            $table->index('type_evenement');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evenements_psp');
    }
};
