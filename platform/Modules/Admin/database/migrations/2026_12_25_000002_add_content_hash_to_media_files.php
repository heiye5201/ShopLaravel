<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            $table->char('content_hash', 64)->nullable()->unique();
        });

        // Keep all historical URLs; only the first copy needs to own the unique hash.
        $disk = Storage::disk('public');
        foreach (DB::table('media_files')->select('id', 'path')->lazyById() as $row) {
            if ($disk->exists($row->path)) {
                $hash = hash_file('sha256', $disk->path($row->path));
                if (! DB::table('media_files')->where('content_hash', $hash)->exists()) {
                    DB::table('media_files')->where('id', $row->id)->update(['content_hash' => $hash]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('media_files', function (Blueprint $table) {
            $table->dropUnique(['content_hash']);
            $table->dropColumn('content_hash');
        });
    }
};
