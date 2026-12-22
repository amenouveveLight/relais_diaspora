<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecritures', function (Blueprint $table) {
            $table->id('id_ecriture');
            $table->foreignId('paiement_id')->constrained('paiements', 'id_paiement')->restrictOnDelete();
            $table->string('type', 20);
            $table->unsignedInteger('montant_fcfa');
            $table->text('description')->nullable();
            $table->timestampTz('cree_le')->useCurrent();

            $table->index('paiement_id');
            $table->index('type');
        });

        DB::statement("ALTER TABLE ecritures ADD CONSTRAINT ecritures_type_check CHECK (type IN ('BLOCAGE','LIBERATION','REMBOURSEMENT'))");
        DB::statement('ALTER TABLE ecritures ADD CONSTRAINT ecritures_montant_check CHECK (montant_fcfa > 0)');

        // Trigger PostgreSQL pour interdire UPDATE et DELETE sur ecritures
        DB::unprepared("
            CREATE OR REPLACE FUNCTION ecritures_prevent_modification()
            RETURNS TRIGGER AS $$
            BEGIN
                RAISE EXCEPTION 'Modification interdite sur la table ecritures : seules les insertions sont autorisées';
            END;
            $$ LANGUAGE plpgsql;
        ");

        DB::unprepared('
            CREATE TRIGGER ecritures_prevent_update
            BEFORE UPDATE ON ecritures
            FOR EACH ROW
            EXECUTE FUNCTION ecritures_prevent_modification();
        ');

        DB::unprepared('
            CREATE TRIGGER ecritures_prevent_delete
            BEFORE DELETE ON ecritures
            FOR EACH ROW
            EXECUTE FUNCTION ecritures_prevent_modification();
        ');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS ecritures_prevent_update ON ecritures');
        DB::unprepared('DROP TRIGGER IF EXISTS ecritures_prevent_delete ON ecritures');
        DB::unprepared('DROP FUNCTION IF EXISTS ecritures_prevent_modification');
        Schema::dropIfExists('ecritures');
    }
};
