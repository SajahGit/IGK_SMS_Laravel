<?php

namespace App\Support;

use Illuminate\Validation\DatabasePresenceVerifier;

/**
 * Closes IDOR through validation rules: `exists:classes,id` and friends only
 * "see" the Branch Admin's own branch. Applies to lookups by `id` only, so
 * `unique` rules on other columns (email, admission_no ...) are unchanged.
 */
class BranchAwarePresenceVerifier extends DatabasePresenceVerifier
{
    /** table => 'id' (branches) | null (own branch_id) | [fk, parentTable] */
    private const TABLES = [
        'branches' => 'id',
        'classes' => null, 'students' => null, 'invoices' => null, 'employees' => null, 'teachers' => null,
        'journal_entries' => null, 'inventory_items' => null, 'suppliers' => null,
        'purchase_orders' => null, 'hostels' => null, 'cafeteria_items' => null, 'transport_vehicles' => null,
        'transport_routes' => null, 'library_copies' => null, 'payroll_runs' => null,
        'payroll_entries' => ['employee_id', 'employees'],
        'class_subject' => ['class_id', 'classes'],
        'exams' => ['class_id', 'classes'],
        'attendance_sessions' => ['class_id', 'classes'],
        'payments' => ['invoice_id', 'invoices'],
        'hostel_rooms' => ['hostel_id', 'hostels'],
        'transport_stops' => ['transport_route_id', 'transport_routes'],
        'leave_requests' => ['employee_id', 'employees'],
        'payroll_deductions' => ['employee_id', 'employees'],
        'library_loans' => ['student_id', 'students'],
    ];

    public function getCount($collection, $column, $value, $excludeId = null, $idColumn = null, array $extra = [])
    {
        return parent::getCount($collection, $column, $value, $excludeId, $idColumn, $this->withBranch($collection, $column, $extra));
    }

    public function getMultiCount($collection, $column, array $values, array $extra = [])
    {
        return parent::getMultiCount($collection, $column, $values, $this->withBranch($collection, $column, $extra));
    }

    private function withBranch(string $table, string $column, array $extra): array
    {
        $branchId = BranchContext::branchAdminId();
        $table = strtolower(preg_replace('/^.*\./', '', $table));

        if ($branchId === null || $column !== 'id' || ! array_key_exists($table, self::TABLES)) {
            return $extra;
        }

        $rule = self::TABLES[$table];
        $extra[] = match (true) {
            $rule === 'id' => fn ($query) => $query->where('id', $branchId),
            $rule === null => fn ($query) => $query->where('branch_id', $branchId),
            default => fn ($query) => $query->whereIn($rule[0], $this->connection()->table($rule[1])->where('branch_id', $branchId)->select('id')),
        };

        return $extra;
    }

    private function connection()
    {
        return $this->db->connection($this->connection);
    }
}
