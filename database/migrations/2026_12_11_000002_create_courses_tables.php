<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('tagline')->nullable();          // "Beginner to Advanced Trading Masterclass"
            $table->string('badge')->nullable();            // "BEGINNER TO ADVANCED"
            $table->string('level')->nullable();            // "ADVANCED", "PRO"
            $table->string('duration_label')->nullable();   // "10 sessions", "Ongoing", "Developing"
            $table->decimal('price', 10, 2)->default(0);    // 0 = free
            $table->string('currency', 8)->default('USD');
            $table->json('bullets')->nullable();
            $table->text('description')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('playlist_id')->nullable();      // YouTube unlisted playlist
            $table->string('trading_type')->nullable();     // forex|binary|stocks|null
            $table->string('status')->default('published');  // draft|published|coming_soon
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('day_range')->nullable(); // "Days 1–9"
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('module_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->unsignedInteger('position')->default(0);
            $table->string('youtube_video_id')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('published')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lessons');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('courses');
    }
};
