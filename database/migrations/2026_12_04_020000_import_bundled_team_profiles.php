<?php

use Database\Seeders\TeamMemberSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(TeamMemberSeeder::class)->run();
    }

    public function down(): void
    {
        // Team identities may have been edited locally; rollback does not delete them.
    }
};
