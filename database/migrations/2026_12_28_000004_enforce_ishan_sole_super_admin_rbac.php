<?php

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Assign Ishan as the ONLY Super Admin and demote all other existing accounts
     * to the standard Employee role without deleting or moving any files/folders.
     */
    public function up(): void
    {
        $superAdminRole = Role::firstOrCreate(
            ['slug' => 'super-admin'],
            ['name' => 'Super Admin', 'description' => 'Sole full-access administrator']
        );

        $employeeRole = Role::firstOrCreate(
            ['slug' => 'employee'],
            ['name' => 'Employee', 'description' => 'Standard employee with access only to their assigned drive']
        );

        // Ensure Super Admin has all permissions
        $allPermissionIds = Permission::pluck('id')->all();
        if (!empty($allPermissionIds)) {
            $superAdminRole->permissions()->sync($allPermissionIds);
        }

        // Ensure Employee role has ONLY minimal standard permissions (no admin, user mgmt, roles, imports, audit, or global delete)
        $employeePermIds = Permission::whereIn('slug', [
            'files.view',
            'files.upload',
            'files.download',
            'folders.create',
        ])->pluck('id')->all();
        if (!empty($employeePermIds)) {
            $employeeRole->permissions()->sync($employeePermIds);
        }

        // Identify Ishan's existing account
        $ishan = User::where('email', 'ishan@arklehomes.com.au')->first();
        if (!$ishan) {
            return;
        }

        // Assign ONLY super-admin role to Ishan
        $ishan->roles()->sync([$superAdminRole->id]);

        // Assign ONLY employee role to all other accounts (removes super-admin/admin/ceo/director privileges)
        $otherUsers = User::where('id', '!=', $ishan->id)->get();
        foreach ($otherUsers as $other) {
            $other->roles()->sync([$employeeRole->id]);
        }
    }

    public function down(): void
    {
        // Intentionally left non-destructive so privileges are never accidentally re-granted on rollback.
    }
};
