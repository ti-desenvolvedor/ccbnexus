<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Idempotente: em MySQL o CREATE não entra em transação; se a 1.ª tabela
        // já existir e a migration não estiver em `migrations`, o re-run não deve falhar.
        if (! Schema::hasTable('scoped_role_assignments')) {
            Schema::create('scoped_role_assignments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('role_id')->nullable();
                $table->foreignId('regional_id')->constrained('regionals')->cascadeOnDelete();
                $table->foreignId('administration_id')->nullable()->constrained('administrations')->nullOnDelete();
                $table->timestamps();

                $table->index(['user_id', 'regional_id']);
                $table->index(['regional_id', 'administration_id']);
            });
        }

        if (! Schema::hasTable('scoped_role_assignment_event_type')) {
            Schema::create('scoped_role_assignment_event_type', function (Blueprint $table) {
                $table->id();
                $table->foreignId('scoped_role_assignment_id')
                    ->constrained('scoped_role_assignments')
                    ->cascadeOnDelete();
                $table->foreignId('event_type_id')->constrained('event_types')->cascadeOnDelete();
                $table->unique(
                    ['scoped_role_assignment_id', 'event_type_id'],
                    'sra_event_type_unique'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('scoped_role_assignment_event_type');
        Schema::dropIfExists('scoped_role_assignments');
    }
};
