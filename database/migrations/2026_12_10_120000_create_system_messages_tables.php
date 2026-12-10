<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_messages', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16); // message | alert | notice
            $table->string('subject');
            $table->text('body');
            $table->foreignId('regional_id')->nullable()->constrained('regionals')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->nullableMorphs('source');
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['kind', 'created_at']);
            $table->index(['regional_id', 'created_at']);
        });

        Schema::create('system_message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_message_id')->constrained('system_messages')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->string('email_status', 16)->default('none'); // none | sent | failed | skipped
            $table->string('whatsapp_status', 16)->default('none');
            $table->json('delivery_meta')->nullable();
            $table->timestamps();

            $table->unique(['system_message_id', 'user_id'], 'system_message_recipients_unique');
            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_message_recipients');
        Schema::dropIfExists('system_messages');
    }
};
