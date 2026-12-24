<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('readers', 'customers');
    }

    public function down(): void
    {
        Schema::rename('customers', 'readers');
    }
};
