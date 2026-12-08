<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Old TargetTahunanSeeder inserted explicit ids, leaving the pg sequence behind MAX(id)
// → every new target insert failed with a duplicate primary key. Realign it once.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') return;
        DB::statement("SELECT setval(pg_get_serial_sequence('target_tahunan', 'id'), COALESCE((SELECT MAX(id) FROM target_tahunan), 0) + 1, false)");
    }

    public function down(): void {}
};
