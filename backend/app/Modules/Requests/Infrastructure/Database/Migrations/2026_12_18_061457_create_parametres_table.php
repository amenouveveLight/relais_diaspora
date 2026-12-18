<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parametres', function (Blueprint $table) {
            $table->id('id_parametre');
            $table->string('cle', 100)->unique();
            $table->text('valeur');
            $table->timestampTz('date_creation')->useCurrent();
            $table->timestampTz('date_modification')->useCurrent();

            $table->index('cle');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres');
    }
};
