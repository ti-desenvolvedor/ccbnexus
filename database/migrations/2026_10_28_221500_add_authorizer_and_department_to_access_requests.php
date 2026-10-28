<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('access_requests', function (Blueprint $table) {
            $table->string('authorizer_name')->nullable()->after('message');
            $table->string('department_name')->nullable()->after('authorizer_name');
            $table->foreignId('public_department_id')
                ->nullable()
                ->after('department_name')
                ->constrained('public_departments')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('public_department_id');
            $table->dropColumn(['authorizer_name', 'department_name']);
        });
    }
};
