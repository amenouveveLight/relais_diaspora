<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('
            CREATE TRIGGER ecritures_prevent_truncate
            BEFORE TRUNCATE ON ecritures
            FOR EACH STATEMENT
            EXECUTE FUNCTION ecritures_prevent_modification();
        ');
    }

    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS ecritures_prevent_truncate ON ecritures');
    }
};
