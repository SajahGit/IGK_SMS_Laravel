<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only audit: rows whose branch_id is NULL or points to a missing/inactive branch. No data is changed. */
class AuditBranchIntegrity extends Command
{
    protected $signature = 'branches:audit';

    protected $description = 'List rows with a missing or invalid branch_id (read-only)';

    public function handle(): int
    {
        $tables = ['users', 'students', 'classes', 'teachers', 'employees', 'invoices', 'journal_entries', 'payroll_entries',
            'inventory_items', 'suppliers', 'purchase_orders', 'hostels', 'cafeteria_items', 'transport_vehicles',
            'transport_routes', 'library_copies', 'payroll_runs', 'staff_attendance'];
        $validIds = DB::table('branches')->whereNull('deleted_at')->where('is_active', true)->pluck('id');
        $rows = [];

        foreach ($tables as $t) {
            if (! Schema::hasTable($t) || ! Schema::hasColumn($t, 'branch_id')) {
                continue;
            }
            $null = DB::table($t)->whereNull('branch_id')->count();
            $bad = DB::table($t)->whereNotNull('branch_id')->whereNotIn('branch_id', $validIds)->count();
            $rows[] = [$t, $null, $bad];
        }
        $badAdmins = DB::table('users')->whereRaw("lower(role) = 'branch admin'")
            ->where(fn ($q) => $q->whereNull('branch_id')->orWhereNotIn('branch_id', $validIds))->count();

        $this->table(['table', 'NULL branch_id', 'invalid branch_id'], $rows);
        $this->line("Branch Admins without a valid branch: {$badAdmins}");

        return self::SUCCESS;
    }
}
