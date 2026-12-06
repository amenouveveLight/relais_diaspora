<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('codes_otp', function (Blueprint $table) {
            $table->id('id_otp');
            $table->foreignId('utilisateur_id')
                ->constrained('utilisateurs', 'id_utilisateur')->restrictOnDelete();
            $table->string('finalite', 30);
            $table->string('code_hash', 255);
            $table->timestampTz('expire_le');
            $table->smallInteger('tentatives')->default(0);
            $table->timestampTz('utilise_le')->nullable();
            $table->index(['utilisateur_id', 'finalite']);
        });

        DB::statement("ALTER TABLE codes_otp ADD CONSTRAINT codes_otp_finalite_check CHECK (finalite IN ('CONNEXION','CONFIRMATION_PAIEMENT'))");
        DB::statement('ALTER TABLE codes_otp ADD CONSTRAINT codes_otp_tentatives_check CHECK (tentatives >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('codes_otp');
    }
};
