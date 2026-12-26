<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSION = 'excluir_relatorio_agenda';

    public function up(): void
    {
        Schema::table('agenda_reports', function (Blueprint $table) {
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            $table->string('deletion_reason', 500)->nullable()->after('deleted_by');
            $table->index(['regional_id', 'administration_id', 'year', 'deleted_at'], 'agr_owner_deleted_idx');
        });

        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')
            ->where('name', self::PERMISSION)
            ->where('guard_name', 'web')
            ->value('id');

        if (! $permissionId) {
            $permissionId = DB::table('permissions')->insertGetId([
                'name' => self::PERMISSION,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $adminRoleId = DB::table('roles')
            ->where('name', 'Administrador')
            ->where('guard_name', 'web')
            ->value('id');

        if ($adminRoleId && ! DB::table('role_has_permissions')->where(['permission_id' => $permissionId, 'role_id' => $adminRoleId])->exists()) {
            DB::table('role_has_permissions')->insert(['permission_id' => $permissionId, 'role_id' => $adminRoleId]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')
                ->where('name', self::PERMISSION)
                ->where('guard_name', 'web')
                ->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        Schema::table('agenda_reports', function (Blueprint $table) {
            $table->dropForeign(['deleted_by']);
            $table->dropIndex('agr_owner_deleted_idx');
            $table->dropColumn(['deleted_by', 'deletion_reason']);
            $table->dropSoftDeletes();
        });
    }
};
