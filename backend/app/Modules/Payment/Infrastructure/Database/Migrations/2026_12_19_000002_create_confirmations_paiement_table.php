<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('confirmations_paiement', function (Blueprint $table) {
            $table->id('id_confirmation');
            $table->foreignId('paiement_id')->constrained('paiements', 'id_paiement')->restrictOnDelete();
            $table->string('role', 20);
            $table->timestampTz('confirme_le')->useCurrent();

            $table->unique(['paiement_id', 'role']);
            $table->index('paiement_id');
        });

        DB::statement("ALTER TABLE confirmations_paiement ADD CONSTRAINT confirmations_paiement_role_check CHECK (role IN ('CLIENT','INTERVENANT'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('confirmations_paiement');
    }
};
