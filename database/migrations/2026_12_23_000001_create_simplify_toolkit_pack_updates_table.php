<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // How far Update pack is on a server. In the cache it was lost when someone cleared the cache halfway, and the
        // server stayed off (TK-B30).
        if (Schema::hasTable('simplify_toolkit_pack_updates')) {
            return;
        }
        Schema::create('simplify_toolkit_pack_updates', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('server_id')->unique();
            $table->string('stage', 32)->index();
            $table->json('state');
            $table->timestamps();

            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
        });
    }

    /** Removing Toolkit keeps its data (Pelican rolls back a plugin's migrations on removal), so a reinstall finds every setting again. */
    public function down(): void {}
};
