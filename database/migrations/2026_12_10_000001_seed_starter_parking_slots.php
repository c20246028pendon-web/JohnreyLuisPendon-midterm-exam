<?php

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Seed the starter parking zones and slots so deployed environments
     * (where `db:seed` is never run) are not empty. The seeder is idempotent.
     */
    public function up(): void
    {
        (new DatabaseSeeder)->run();
    }

    public function down(): void
    {
        // Intentionally left empty: seeded data may already be in use.
    }
};
