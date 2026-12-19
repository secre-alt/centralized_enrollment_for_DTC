<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class EntranceExaminationPermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['admissions.confirm', 'entrance-exams.manage-schedules', 'entrance-exams.approve-bookings',
            'entrance-exams.record-attendance', 'entrance-exams.record-results', 'entrance-exams.verify-results',
            'entrance-exams.release-results', 'entrance-exams.view'] as $name) {
            $permission = Permission::findOrCreate($name, 'web');
            foreach (['admin', 'registrar'] as $role) {
                Role::findByName($role, 'web')->givePermissionTo($permission);
            }
        }
        // Revocation is assigned individually to authorized operators.
        Permission::findOrCreate('entrance-exams.revoke-results', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
