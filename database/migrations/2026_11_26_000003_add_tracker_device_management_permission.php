<?php

use App\Constants\Constants;
use App\Models\AuthSidebarMenu;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::where('name', 'manage_tracker_devices')->where('guard_name', 'web')->first();
        if (!$permission) {
            $permission = new Permission();
            $permission->name = 'manage_tracker_devices';
            $permission->guard_name = 'web';
            $permission->title = 'Manage GPS tracker devices';
            $permission->category = 'Vehicle Management';
            $permission->save();
        }

        foreach (Role::whereIn('name', [Constants::SUPERADMIN, Constants::ADMIN])->get() as $role) {
            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
            if (!$role->availablePermissions()->whereKey($permission->getKey())->exists()) {
                $role->availablePermissions()->attach($permission->getKey());
            }
        }

        if (Schema::hasTable('auth_sidebar_menus') && !AuthSidebarMenu::where('route', 'tracker_device.index')->exists()) {
            $parentId = AuthSidebarMenu::query()
                ->whereNull('parent_id')
                ->where('route', 'vehicle.index')
                ->value('id');
            $menuId = (string) Str::uuid();

            DB::table('auth_sidebar_menus')->insert([
                'id' => $menuId,
                'parent_id' => $parentId,
                'name' => 'GPS Trackers',
                'icon' => 'fa-location-dot',
                'route' => 'tracker_device.index',
                'route_param' => '',
                'sort_order' => 9,
                'main_permission_key' => 'manage_tracker_devices',
                'status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('auth_sidebar_menu_permissions')) {
                DB::table('auth_sidebar_menu_permissions')->insert([
                    'id' => (string) Str::uuid(),
                    'auth_sidebar_menu_id' => $menuId,
                    'permission_id' => $permission->getKey(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (Schema::hasTable('auth_sidebar_menus')) {
            DB::table('auth_sidebar_menus')->where('route', 'tracker_device.index')->delete();
        }

        $permission = Permission::where('name', 'manage_tracker_devices')->first();
        if ($permission) {
            foreach (Role::all() as $role) {
                $role->revokePermissionTo($permission);
                $role->availablePermissions()->detach($permission->getKey());
            }
            $permission->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
