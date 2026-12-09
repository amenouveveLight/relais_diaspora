<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->timestampTz('date_modification')->nullable()->after('date_creation');
            $table->timestampTz('date_cloture')->nullable()->after('date_modification');
            $table->text('motif_annulation')->nullable()->after('date_cloture');
        });
    }

    public function down(): void
    {
        Schema::table('demandes', function (Blueprint $table) {
            $table->dropColumn(['date_modification', 'date_cloture', 'motif_annulation']);
        });
    }
};
