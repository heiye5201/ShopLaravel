<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('installed_apps', function (Blueprint $table) {
            $table->string('slug')->primary();
            $table->timestamp('installed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installed_apps');
    }
};
