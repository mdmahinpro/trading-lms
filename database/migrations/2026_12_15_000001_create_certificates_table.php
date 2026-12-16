<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Course completion certificates.
 *
 * One row per issued certificate. The certificate number is what a third
 * party checks on the public verification page, so it must be unique and
 * must not change once issued.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enrollment_id')->nullable()->constrained()->nullOnDelete();

            // The public verification identifier, e.g. "TII-2026-000123".
            $table->string('certificate_number')->unique();

            // The name printed on the certificate. It is captured at issue
            // time so the certificate still reads correctly if the student
            // later changes their account name.
            $table->string('recipient_name');
            $table->string('course_title');

            // Path to the generated PDF inside the public disk.
            $table->string('pdf_path')->nullable();

            $table->timestamp('issued_at');
            $table->timestamp('revoked_at')->nullable();
            $table->string('revoked_reason')->nullable();

            $table->timestamps();

            // A student holds at most one certificate per course.
            $table->unique(['user_id', 'course_id']);
            $table->index('certificate_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certificates');
    }
};
