<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\Teacher;
use App\Models\User;
use App\Services\EmployeeSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Synchronizes missing branch_id links and staff employee profiles across
 * users, teachers, employees, students, guardians, and staff attendance.
 */
class SyncBranchConnectivity extends Command
{
    protected $signature = 'branches:sync';

    protected $description = 'Synchronize branch_id links across teachers, employees, students, guardians, and staff';

    public function handle(): int
    {
        $teachersSynced = 0;
        $employeesSynced = 0;
        $studentsSynced = 0;
        $guardiansSynced = 0;
        $profilesEnsured = 0;

        DB::transaction(function () use (&$teachersSynced, &$employeesSynced, &$studentsSynced, &$guardiansSynced, &$profilesEnsured): void {
            // 1. Sync teachers.branch_id from linked user or employee.
            Teacher::withoutGlobalScopes()->whereNull('branch_id')->with(['user', 'employee'])->chunkById(100, function ($teachers) use (&$teachersSynced): void {
                foreach ($teachers as $teacher) {
                    $branchId = $teacher->user?->branch_id ?? $teacher->employee?->branch_id;
                    if ($branchId !== null) {
                        $teacher->forceFill(['branch_id' => $branchId])->saveQuietly();
                        $teachersSynced++;
                    }
                }
            });

            // 2. Sync employees.branch_id from linked teacher or user.
            Employee::withoutGlobalScopes()->whereNull('branch_id')->with(['teacher', 'user'])->chunkById(100, function ($employees) use (&$employeesSynced): void {
                foreach ($employees as $employee) {
                    $branchId = $employee->teacher?->branch_id ?? $employee->user?->branch_id;
                    if ($branchId !== null) {
                        $employee->forceFill(['branch_id' => $branchId])->saveQuietly();
                        $employeesSynced++;
                    }
                }
            });

            // 3. Sync student users.branch_id from students.branch_id.
            $studentsSynced = DB::update(
                "UPDATE users u INNER JOIN students s ON s.user_id = u.id SET u.branch_id = s.branch_id WHERE u.branch_id IS NULL AND s.branch_id IS NOT NULL"
            );

            // 4. Sync guardian users.branch_id from their primary/linked student's branch_id.
            $guardiansSynced = DB::update(
                "UPDATE users u
                 INNER JOIN guardians g ON g.user_id = u.id
                 SET u.branch_id = COALESCE(
                     (SELECT s1.branch_id FROM students s1 WHERE s1.guardian_id = g.id AND s1.branch_id IS NOT NULL ORDER BY s1.id LIMIT 1),
                     (SELECT s2.branch_id FROM guardian_student gs INNER JOIN students s2 ON s2.id = gs.student_id WHERE gs.guardian_id = g.id AND s2.branch_id IS NOT NULL ORDER BY gs.is_primary DESC, s2.id LIMIT 1)
                 )
                 WHERE u.branch_id IS NULL"
            );

            // 5. Ensure every active staff user has a linked Employee record in their branch.
            User::query()
                ->whereIn('role', ['super-admin', 'super admin', 'admin', 'institution admin', 'branch admin', 'teacher', 'registrar', 'accountant', 'librarian', 'staff'])
                ->chunkById(100, function ($users) use (&$profilesEnsured): void {
                    foreach ($users as $user) {
                        if (! Employee::withoutGlobalScopes()->where('user_id', $user->id)->exists()) {
                            if (EmployeeSyncService::ensureForStaffUser($user)) {
                                $profilesEnsured++;
                            }
                        }
                    }
                });
        });

        $this->info("Synchronized: teachers={$teachersSynced}, employees={$employeesSynced}, student_users={$studentsSynced}, guardian_users={$guardiansSynced}, employee_profiles={$profilesEnsured}");

        return self::SUCCESS;
    }
}
