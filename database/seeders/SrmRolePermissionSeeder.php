<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SrmRolePermissionSeeder extends Seeder
{
    private const SRM_PERMISSIONS = [
        // Clients
        'view_any_srm_client', 'view_srm_client', 'create_srm_client', 'update_srm_client',
        'delete_srm_client', 'delete_any_srm_client', 'force_delete_srm_client',
        'force_delete_any_srm_client', 'restore_srm_client', 'restore_any_srm_client',
        'replicate_srm_client', 'reorder_srm_client',
        // Visits
        'view_any_srm_visit', 'view_srm_visit', 'create_srm_visit', 'update_srm_visit',
        'delete_srm_visit', 'delete_any_srm_visit', 'force_delete_srm_visit',
        'force_delete_any_srm_visit', 'restore_srm_visit', 'restore_any_srm_visit',
        'replicate_srm_visit', 'reorder_srm_visit',
        // Follow-ups
        'view_any_srm_followup', 'view_srm_followup', 'create_srm_followup', 'update_srm_followup',
        'delete_srm_followup', 'delete_any_srm_followup', 'force_delete_srm_followup',
        'force_delete_any_srm_followup', 'restore_srm_followup', 'restore_any_srm_followup',
        'replicate_srm_followup', 'reorder_srm_followup',
        // Attendance
        'view_any_srm_attendance', 'view_srm_attendance', 'create_srm_attendance', 'update_srm_attendance',
        'delete_srm_attendance', 'delete_any_srm_attendance', 'force_delete_srm_attendance',
        'force_delete_any_srm_attendance', 'restore_srm_attendance', 'restore_any_srm_attendance',
        'replicate_srm_attendance', 'reorder_srm_attendance',
        // Quotations
        'view_any_srm_quotation', 'view_srm_quotation', 'create_srm_quotation', 'update_srm_quotation',
        'delete_srm_quotation', 'delete_any_srm_quotation', 'force_delete_srm_quotation',
        'force_delete_any_srm_quotation', 'restore_srm_quotation', 'restore_any_srm_quotation',
        'replicate_srm_quotation', 'reorder_srm_quotation',
        // Orders
        'view_any_srm_order', 'view_srm_order', 'create_srm_order', 'update_srm_order',
        'delete_srm_order', 'delete_any_srm_order', 'force_delete_srm_order',
        'force_delete_any_srm_order', 'restore_srm_order', 'restore_any_srm_order',
        'replicate_srm_order', 'reorder_srm_order',
        // Payments
        'view_any_srm_payment', 'view_srm_payment', 'create_srm_payment', 'update_srm_payment',
        'delete_srm_payment', 'delete_any_srm_payment', 'force_delete_srm_payment',
        'force_delete_any_srm_payment', 'restore_srm_payment', 'restore_any_srm_payment',
        'replicate_srm_payment', 'reorder_srm_payment',
    ];

    // Coordinator: full SRM access
    private const COORDINATOR_ALLOWED = self::SRM_PERMISSIONS;

    // Sales Executive: view + create + update (no delete/force/restore/reorder)
    private const SALES_EXECUTIVE_ALLOWED = [
        'view_any_srm_client', 'view_srm_client', 'create_srm_client', 'update_srm_client',
        'view_any_srm_visit', 'view_srm_visit', 'create_srm_visit', 'update_srm_visit',
        'view_any_srm_followup', 'view_srm_followup', 'create_srm_followup', 'update_srm_followup',
        'view_any_srm_attendance', 'view_srm_attendance', 'create_srm_attendance', 'update_srm_attendance',
        'view_any_srm_quotation', 'view_srm_quotation', 'create_srm_quotation', 'update_srm_quotation',
        'view_any_srm_order', 'view_srm_order', 'create_srm_order', 'update_srm_order',
        'view_any_srm_payment', 'view_srm_payment', 'create_srm_payment', 'update_srm_payment',
    ];

    // Read-only User: view only
    private const READ_ONLY_ALLOWED = [
        'view_any_srm_client', 'view_srm_client',
        'view_any_srm_visit', 'view_srm_visit',
        'view_any_srm_followup', 'view_srm_followup',
        'view_any_srm_attendance', 'view_srm_attendance',
        'view_any_srm_quotation', 'view_srm_quotation',
        'view_any_srm_order', 'view_srm_order',
        'view_any_srm_payment', 'view_srm_payment',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::SRM_PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        // Coordinator role
        $coordinator = Role::firstOrCreate(['name' => 'coordinator', 'guard_name' => 'web']);
        $coordinator->syncPermissions(Permission::whereIn('name', self::COORDINATOR_ALLOWED)->get());

        // Sales Executive role
        $salesExec = Role::firstOrCreate(['name' => 'sales_executive', 'guard_name' => 'web']);
        $salesExec->syncPermissions(Permission::whereIn('name', self::SALES_EXECUTIVE_ALLOWED)->get());

        // Read-only User role
        $readOnly = Role::firstOrCreate(['name' => 'read_only_user', 'guard_name' => 'web']);
        $readOnly->syncPermissions(Permission::whereIn('name', self::READ_ONLY_ALLOWED)->get());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}