<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_seo_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('title')->default('');
            $table->text('description');
            $table->text('keywords');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_seo_settings');
    }
};
