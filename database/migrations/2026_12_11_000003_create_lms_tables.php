<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // LMS lifecycle: PENDING signups cannot log in until an admin approves them (C22).
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('status')->default('pending')->index()->after('password'); // pending|approved|rejected
            $table->boolean('is_admin')->default(false)->after('status');
            $table->timestamp('approved_at')->nullable()->after('is_admin');
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending')->index(); // pending|approved|rejected
            $table->timestamp('approved_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained()->cascadeOnDelete();
            $table->string('method')->default('bkash');   // bkash|nagad|card|other
            $table->string('trx_id');
            $table->string('sender_number')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('screenshot')->nullable();
            $table->string('status')->default('pending')->index(); // pending|verified|rejected
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });

        // One lean row per user per lesson — the Completed tick is set at >=95% watched.
        Schema::create('lesson_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('watch_seconds')->default(0);
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'lesson_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_progress');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('enrollments');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone', 'status', 'is_admin', 'approved_at']);
        });
    }
};
