<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('news_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('section', 20);
            $table->string('intro', 240);
            $table->string('image');
            $table->mediumText('body');
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        $stories = require __DIR__.'/../data/journal.php';
        foreach (array_reverse($stories) as $story) {
            $story['image'] = '/images/journal/'.$story['image'].'.svg';
            $story['body'] = '<p>'.str_replace('\n\n', '</p><p>', e($story['body'])).'</p>';
            DB::table('news_articles')->insert($story + [
                'created_at' => now(), 'updated_at' => now(), 'published_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('news_articles');
    }
};
