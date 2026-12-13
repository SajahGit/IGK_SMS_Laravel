<?php

namespace App\Providers;

use App\Models\CafeteriaItem;
use App\Models\Employee;
use App\Models\Hostel;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\JournalEntry;
use App\Models\LibraryCopy;
use App\Models\PayrollRun;
use App\Models\PurchaseOrder;
use App\Models\SchoolClass;
use App\Models\Scopes\BranchOwned;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Supplier;
use App\Models\TransportRoute;
use App\Models\TransportVehicle;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\ValidationException;

/**
 * Multi-Branch Management - Phase 2.
 *
 * Applies the BranchOwned global scope to operational models added after
 * Phase 1 and stamps branch_id from the active campus. Global administrators
 * use the selected campus; unassigned staff are denied branch-owned data when
 * campuses are configured, while legacy single-campus installations remain compatible.
 */
class BranchIsolationServiceProvider extends ServiceProvider
{
    /** @var list<class-string<Model>> Phase 2 models (scope is added here). */
    public const PHASE_TWO_MODELS = [
        InventoryItem::class, Supplier::class, PurchaseOrder::class,
        Hostel::class, CafeteriaItem::class,
        TransportVehicle::class, TransportRoute::class,
        LibraryCopy::class, PayrollRun::class, StaffAttendance::class,
    ];

    /** @var list<class-string<Model>> Phase 1 models (scope already in the model). */
    public const PHASE_ONE_MODELS = [
        Student::class, SchoolClass::class, Invoice::class, Employee::class, JournalEntry::class,
    ];

    /**
     * Branch Admin hard scoping for models without their own branch_id.
     * [model => [foreignKey, parentTable]]  (foreignKey null = own branch_id)
     */
    private function branchAdminMap(): array
    {
        $T = fn (string $m) => (new $m)->getTable();

        return [
            \App\Models\Teacher::class => [null, null],
            \App\Models\PayrollEntry::class => ['employee_id', 'employees'],
            \App\Models\Attendance::class => ['student_id', 'students'],
            \App\Models\AttendanceSession::class => ['class_id', 'classes'],
            \App\Models\Exam::class => ['class_id', 'classes'],
            \App\Models\Result::class => ['student_id', 'students'],
            \App\Models\SubjectResult::class => ['student_id', 'students'],
            \App\Models\TermResult::class => ['student_id', 'students'],
            \App\Models\TermResultGeneration::class => ['class_id', 'classes'],
            \App\Models\ClassSubject::class => ['class_id', 'classes'],
            \App\Models\StudentDocument::class => ['student_id', 'students'],
            \App\Models\HostelAssignment::class => ['student_id', 'students'],
            \App\Models\StudentTransportAssignment::class => ['student_id', 'students'],
            \App\Models\LibraryLoan::class => ['student_id', 'students'],
            \App\Models\BiometricEvent::class => ['student_id', 'students'],
            \App\Models\CafeteriaOrder::class => ['student_id', 'students'],
            \App\Models\Payment::class => ['invoice_id', 'invoices'],
            \App\Models\PaymentReversal::class => ['invoice_id', 'invoices'],
            \App\Models\InvoiceItem::class => ['invoice_id', 'invoices'],
            \App\Models\LeaveRequest::class => ['employee_id', 'employees'],
            \App\Models\PayrollDeduction::class => ['employee_id', 'employees'],
            \App\Models\JournalLine::class => ['journal_entry_id', 'journal_entries'],
            \App\Models\HostelRoom::class => ['hostel_id', 'hostels'],
            \App\Models\LibraryFine::class => ['loan_id', $T(\App\Models\LibraryLoan::class)],
        ];
    }

    public function register(): void
    {
        $this->app->extend('validation.presence', fn ($verifier, $app) => new \App\Support\BranchAwarePresenceVerifier($app['db']));
    }

    public function boot(): void
    {
        $this->app['validator']->setPresenceVerifier($this->app['validation.presence']);

        foreach ($this->branchAdminMap() as $model => [$fk, $parent]) {
            $model::addGlobalScope(new \App\Models\Scopes\BranchAdminScope($fk, $parent));
        }
        foreach (array_merge(self::PHASE_ONE_MODELS, self::PHASE_TWO_MODELS) as $model) {
            // Strict for Branch Admins: shared (NULL-branch) rows are hidden too.
            $model::addGlobalScope(new \App\Models\Scopes\BranchAdminScope);
        }
        \App\Models\TimetableSlot::addGlobalScope(new \App\Models\Scopes\BranchAdminScope(null, null, true));

        foreach (self::PHASE_TWO_MODELS as $model) {
            $model::addGlobalScope(new BranchOwned);
        }

        foreach (array_merge(self::PHASE_ONE_MODELS, self::PHASE_TWO_MODELS, [\App\Models\Teacher::class]) as $model) {
            $model::creating(function (Model $record): void {
                if ($branchAdminId = BranchContext::branchAdminId(Auth::user())) {
                    $record->setAttribute('branch_id', $branchAdminId);

                    return;
                }

                if (array_key_exists('branch_id', $record->getAttributes()) && ($record->getAttribute('branch_id') !== null || BranchContext::isGlobalAdmin(Auth::user()))) {
                    return;
                }

                if ($record->getAttribute('branch_id') !== null) {
                    return;
                }

                /** @var \App\Models\User|null $user */
                $user = Auth::user();
                if (! $user) {
                    return;
                }

                $branchId = BranchContext::activeBranchId($user);
                if ($branchId === null && $record instanceof CafeteriaItem && $record->inventory_item_id) {
                    $branchId = InventoryItem::withoutGlobalScopes()->where('id', $record->inventory_item_id)->value('branch_id');
                }
                if ($branchId !== null) {
                    $record->setAttribute('branch_id', $branchId);

                    return;
                }

                if (! BranchContext::isGlobalAdmin($user) && BranchContext::hasActiveBranches()) {
                    throw ValidationException::withMessages([
                        'branch_id' => 'Assign this account to a campus before creating branch records.',
                    ]);
                }
            });

            $model::updating(function (Model $record): void {
                if ($branchAdminId = BranchContext::branchAdminId(Auth::user())) {
                    $record->setAttribute('branch_id', $branchAdminId);
                }
            });
        }
    }
}
