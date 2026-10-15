<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('access_version')->default(0);
        });
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('registration_enabled')->default(false);
            $table->unsignedInteger('version')->default(0);
            $table->timestamps();
        });
        DB::table('school_settings')->insert(['id' => 1, 'registration_enabled' => false, 'created_at' => now(), 'updated_at' => now()]);

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 100)->index();
            $table->string('subject', 100)->index();
            $table->string('reason', 500);
            $table->json('metadata');
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Fixed Phase 1 defaults. Later permission changes get their own migration.
        $roles = [
            'super_administrator' => ['admin.view', 'users.manage', 'settings.manage', 'audit.view'],
            'school_administrator' => ['admin.view', 'users.manage', 'settings.manage', 'audit.view'],
            'registrar' => ['registrar.view'],
            'accounting_staff' => ['accounting.view'],
            'department_head' => ['department.view'],
            'faculty' => ['faculty.view'],
            'student' => ['student-portal.view'],
        ];
        foreach ($roles as $name => $permissions) {
            $roleId = DB::table('roles')->insertGetId(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
            foreach ($permissions as $name) {
                $permissionId = DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->value('id');
                $permissionId ??= DB::table('permissions')->insertGetId(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
                DB::table('role_has_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }
        }
        $studentRole = DB::table('roles')->where('name', 'student')->value('id');
        DB::table('model_has_roles')->insertUsing(['model_id', 'model_type', 'role_id'],
            DB::table('users')->select('id')->selectRaw('? as model_type, ? as role_id', ['App\\Models\\User', $studentRole])
        );
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('school_settings');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_active', 'access_version']));
    }
};
