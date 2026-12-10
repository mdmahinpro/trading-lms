<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vip_members', function (Blueprint $table) {
            $table->id();
            $table->string('broker')->default('exness')->index();
            $table->string('account_id')->index();
            $table->string('email')->index();
            $table->string('status')->default('active'); // active|inactive
            $table->string('member_label')->nullable();  // e.g. "Gold Member"
            $table->text('notes')->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['broker', 'account_id', 'email']);
        });

        Schema::create('vip_check_logs', function (Blueprint $table) {
            $table->id();
            $table->string('broker');
            $table->string('account_id');
            $table->string('email');
            $table->boolean('found')->default(false);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('guest_email')->nullable();
            $table->string('guest_name')->nullable();
            $table->string('subject');
            $table->string('status')->default('open')->index(); // open|in_progress|resolved|closed
            $table->string('priority')->default('normal');
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = admin reply
            $table->string('author_name')->nullable();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('session_token', 64)->index();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_conversation_id')->constrained('chat_conversations')->cascadeOnDelete();
            $table->string('role'); // user|assistant
            $table->text('body');
            $table->json('sources')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_conversations');
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('vip_check_logs');
        Schema::dropIfExists('vip_members');
    }
};
