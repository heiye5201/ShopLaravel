<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('kind', 20)->index();
            $table->string('title', 255);
            $table->string('status', 20)->default('draft');
            $table->string('policy_type', 50)->nullable();
            $table->text('content');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_pages');
    }
};
