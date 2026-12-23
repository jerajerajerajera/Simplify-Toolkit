<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Off for a server whose modpack should stay as it is, since a new version can break the world in it.
        if (Schema::hasColumn('simplify_toolkit_servers', 'pack_reminders')) {
            return; // Kept on removal; installing again finds the column.
        }
        Schema::table('simplify_toolkit_servers', function (Blueprint $table) {
            $table->boolean('pack_reminders')->default(true);
        });
    }

    /** Removing Toolkit keeps its data (Pelican rolls back a plugin's migrations on removal), so a reinstall finds every setting again. */
    public function down(): void {}
};
