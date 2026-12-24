<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('installed_apps', function (Blueprint $table) {
            $table->boolean('enabled')->default(true);
            $table->boolean('pinned')->default(false);
            $table->boolean('in_navigation')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('installed_apps', function (Blueprint $table) {
            $table->dropColumn(['enabled', 'pinned', 'in_navigation']);
        });
    }
};
