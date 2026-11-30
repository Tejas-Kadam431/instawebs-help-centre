
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutorials', function (Blueprint $table) {
            $table->id();

            $table->string('youtube_video_id', 11);
            $table->string('title');
            $table->string('thumbnail_url', 2048);

            $table->string('feature', 100);
            $table->string('screen_key', 100);
            $table->enum('platform', ['web', 'app']);
            $table->string('language', 10);

            $table->enum('status', ['draft', 'published'])
                ->default('draft');

            $table->foreignId('replaces_id')
                ->nullable()
                ->unique()
                ->constrained('tutorials')
                ->restrictOnDelete();

            $table->enum('health_status', [
                'unknown',
                'available',
                'unavailable',
            ])->default('unknown');

            $table->timestamp('last_checked_at')->nullable();

            $table->timestamps();

            $table->index(['screen_key', 'platform', 'language', 'status']);
            $table->index(['status', 'feature']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorials');
    }
};
