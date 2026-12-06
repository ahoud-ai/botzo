<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('salla_stores', function (Blueprint $table) {
            // The merchant gets the welcome email once, even after a reinstall.
            $table->timestamp('welcome_sent_at')->nullable()->after('installed_at');
        });
    }

    public function down(): void
    {
        Schema::table('salla_stores', function (Blueprint $table) {
            $table->dropColumn('welcome_sent_at');
        });
    }
};
