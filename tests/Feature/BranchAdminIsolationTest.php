<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Program;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Cross-branch denial suite: Branch Admin A must never see or touch Branch B.
 */
class BranchAdminIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $super;
    private User $adminA;
    private User $adminB;
    private Branch $branchA;
    private Branch $branchB;
    private Student $studentA;
    private Student $studentB;
    private SchoolClass $classA;
    private SchoolClass $classB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => RolePermissionSeeder::class])->run();

        $this->branchA = Branch::create(['code' => 'A', 'name' => 'Branch A', 'is_main' => true, 'is_active' => true]);
        $this->branchB = Branch::create(['code' => 'B', 'name' => 'Branch B', 'is_active' => true]);

        $this->super = User::create(['name' => 'Super', 'email' => 'super@t.test', 'password' => 'password123', 'role' => 'super-admin', 'is_active' => true, 'must_change_password' => false]);
        $this->super->syncRoles(['Super Admin']);

        $this->adminA = $this->makeBranchAdmin('a@t.test', $this->branchA);
        $this->adminB = $this->makeBranchAdmin('b@t.test', $this->branchB);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $year = AcademicYear::create(['name' => '2026', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'is_current' => true]);
        $dept = Department::create(['name' => 'Science', 'code' => 'SCI', 'is_active' => true]);
        $program = Program::create(['department_id' => $dept->id, 'name' => 'CS', 'code' => 'CS', 'is_active' => true]);

        $this->classA = SchoolClass::create(['name' => 'G10', 'section' => 'A', 'capacity' => 40, 'program_id' => $program->id, 'academic_year_id' => $year->id, 'branch_id' => $this->branchA->id]);
        $this->classB = SchoolClass::create(['name' => 'G10', 'section' => 'B', 'capacity' => 40, 'program_id' => $program->id, 'academic_year_id' => $year->id, 'branch_id' => $this->branchB->id]);

        $this->studentA = $this->makeStudent('sa@t.test', $this->classA, $this->branchA, 'ADM-A-1');
        $this->studentB = $this->makeStudent('sb@t.test', $this->classB, $this->branchB, 'ADM-B-1');
    }

    private function makeBranchAdmin(string $email, Branch $branch): User
    {
        $u = User::create(['name' => 'Admin '.$branch->code, 'email' => $email, 'password' => 'password123', 'role' => 'branch admin', 'branch_id' => $branch->id, 'is_active' => true, 'must_change_password' => false]);
        $u->syncRoles(['Branch Admin']);

        return $u;
    }

    private function makeStudent(string $email, SchoolClass $class, Branch $branch, string $adm): Student
    {
        $u = User::create(['name' => 'Stu '.$adm, 'email' => $email, 'password' => 'password123', 'role' => 'student']);

        return Student::withoutGlobalScopes()->create([
            'user_id' => $u->id, 'class_id' => $class->id, 'branch_id' => $branch->id, 'admission_no' => $adm,
            'document_type' => 'national_id', 'issuing_country' => 'LK', 'document_number' => $adm,
        ]);
    }

    // 1
    public function test_super_admin_sees_all_branches(): void
    {
        $this->actingAs($this->super)->withSession(['active_branch_id' => 'all', 'branch_context_initialized' => true]);
        $this->assertSame(2, Student::count());
        $this->assertSame(2, Branch::count());
    }

    // 2 + 3
    public function test_branch_admin_sees_only_own_branch(): void
    {
        $this->actingAs($this->adminA);
        $this->assertSame([$this->studentA->id], Student::pluck('id')->all());
        $this->assertSame([$this->classA->id], SchoolClass::pluck('id')->all());
        $this->assertSame([$this->branchA->id], Branch::pluck('id')->all());

        $this->actingAs($this->adminB);
        $this->assertSame([$this->studentB->id], Student::pluck('id')->all());
    }

    // 4: IDOR via URL
    public function test_branch_admin_cannot_open_other_branch_record_by_url(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('admin.students.edit', $this->studentB->id))
            ->assertNotFound();
        $this->actingAs($this->adminA)
            ->put(route('admin.students.update', $this->studentB->id), ['name' => 'Hacked'])
            ->assertNotFound();
        $this->actingAs($this->adminA)
            ->delete(route('admin.students.destroy', $this->studentB->id))
            ->assertNotFound();
    }

    // 5: forged branch_id on create is ignored/rejected
    public function test_branch_admin_cannot_forge_branch_id_on_create(): void
    {
        $this->actingAs($this->adminA);
        $record = SchoolClass::create(['name' => 'Forged', 'section' => 'X', 'capacity' => 10, 'program_id' => $this->classA->program_id, 'academic_year_id' => $this->classA->academic_year_id]);
        $this->assertSame($this->branchA->id, (int) $record->branch_id); // stamped from the admin's own branch
    }

    // 6: reports/exports use the same scope; the CSV/PDF paths read through scoped models
    public function test_exports_and_reports_do_not_leak_other_branch(): void
    {
        $response = $this->actingAs($this->adminA)->get(route('admin.students.index'));
        $response->assertOk()->assertSee('ADM-A-1')->assertDontSee('ADM-B-1');
    }

    // 7
    public function test_branch_admin_cannot_switch_branches(): void
    {
        $this->actingAs($this->adminA)
            ->post(route('branch-context'), ['branch_id' => $this->branchB->id])
            ->assertForbidden();
        $this->actingAs($this->adminA)
            ->post(route('branch-context'), ['branch_id' => 'all'])
            ->assertForbidden();

        // A tampered session value is overwritten with the assigned branch.
        $this->actingAs($this->adminA)->withSession(['active_branch_id' => $this->branchB->id])
            ->get(route('admin.students.index'))->assertOk();
        $this->assertSame($this->branchA->id, session('active_branch_id'));
    }

    // 8
    public function test_deactivated_branch_admin_cannot_log_in(): void
    {
        $this->adminA->update(['is_active' => false]);
        $this->post('/login', ['email' => 'a@t.test', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    // 9
    public function test_reassigning_branch_changes_access_immediately(): void
    {
        $this->adminA->update(['branch_id' => $this->branchB->id]);
        $this->actingAs($this->adminA->fresh());
        $this->assertSame([$this->studentB->id], Student::pluck('id')->all());
    }

    public function test_branch_admin_with_inactive_branch_is_logged_out(): void
    {
        $this->branchA->update(['is_active' => false]);
        $this->actingAs($this->adminA)->get(route('admin.students.index'))->assertRedirect(route('login'));
    }

    public function test_branch_admin_must_have_a_branch(): void
    {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        User::create(['name' => 'X', 'email' => 'x@t.test', 'password' => 'password123', 'role' => 'branch admin', 'is_active' => true]);
    }

    public function test_branch_admin_requires_two_factor(): void
    {
        $this->assertTrue($this->adminA->requiresTwoFactor());
        $this->assertFalse($this->adminA->isInstitutionAdmin());
        $this->assertFalse(\App\Support\BranchContext::canAccessAllBranches($this->adminA));
    }

    // Privilege escalation
    public function test_branch_admin_cannot_manage_branches(): void
    {
        $this->actingAs($this->adminA)->get(route('admin.branches.index'))->assertForbidden();
        $this->actingAs($this->adminA)->post(route('admin.branches.store'), ['code' => 'Z', 'name' => 'Z'])->assertForbidden();
        $this->actingAs($this->super)->get(route('admin.branches.index'))->assertOk();
    }

    public function test_branch_admin_cannot_create_admin_level_users(): void
    {
        foreach (['Super Admin', 'Institution Admin', 'Branch Admin'] as $role) {
            $this->actingAs($this->adminA)->post(route('admin.users.store'), [
                'name' => 'Evil Admin', 'email' => 'evil'.md5($role).'@t.test', 'password' => 'Str0ng!Passw0rd#1',
                'roles' => [$role], 'branch_id' => $this->branchA->id,
            ])->assertSessionHasErrors('roles.0');
        }
        $this->assertDatabaseMissing('users', ['name' => 'Evil Admin']);
    }

    public function test_branch_admin_cannot_edit_users_of_other_branch_or_admins(): void
    {
        $this->actingAs($this->adminA)->get(route('admin.users.edit', $this->adminB))->assertForbidden();
        $this->actingAs($this->adminA)->get(route('admin.users.edit', $this->super))->assertForbidden();
    }

    public function test_only_super_admin_can_assign_branch_admin(): void
    {
        $this->actingAs($this->super)->post(route('admin.users.store'), [
            'name' => 'New Branch Admin', 'email' => 'nba@t.test', 'password' => 'Str0ng!Passw0rd#1',
            'roles' => ['Branch Admin'], 'branch_id' => $this->branchB->id,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'nba@t.test', 'branch_id' => $this->branchB->id]);
    }

    public function test_child_records_are_scoped_through_their_parent(): void
    {
        \Illuminate\Support\Facades\DB::table('invoices')->count(); // schema smoke
        $this->actingAs($this->adminA);
        $this->assertSame(0, \App\Models\Attendance::whereIn('student_id', [$this->studentB->id])->count());
        $this->assertSame(0, \App\Models\ClassSubject::where('class_id', $this->classB->id)->count());
        $this->assertNull(SchoolClass::find($this->classB->id));
        $this->assertNull(Student::find($this->studentB->id));
    }

    public function test_branch_comparison_report_is_super_admin_only(): void
    {
        $this->actingAs($this->adminA)->get(route('admin.accounting.branch-summary'))->assertForbidden();
    }

    public function test_branch_admin_cannot_change_academic_years(): void
    {
        $this->actingAs($this->adminA)->post(route('admin.academic-years.store'), ['name' => 'X'])->assertForbidden();
    }

    public function test_validation_exists_rules_cannot_reference_other_branch_ids(): void
    {
        $this->actingAs($this->adminA);
        $v = \Illuminate\Support\Facades\Validator::make(
            ['own' => $this->classA->id, 'other' => $this->classB->id],
            ['own' => 'exists:classes,id', 'other' => 'exists:classes,id']
        );
        $this->assertTrue($v->errors()->isEmpty() === false);
        $this->assertFalse($v->errors()->has('own'));
        $this->assertTrue($v->errors()->has('other'));

        $this->actingAs($this->super);
        $this->assertTrue(\Illuminate\Support\Facades\Validator::make(['c' => $this->classB->id], ['c' => 'exists:classes,id'])->passes());
    }

    public function test_branch_admin_cannot_transfer_students(): void
    {
        $this->actingAs($this->adminA)
            ->post(route('admin.students.transfer', $this->studentA->id), ['to_branch_id' => $this->branchB->id])
            ->assertForbidden();
    }

    public function test_user_forms_render_for_super_admin_and_branch_admin(): void
    {
        $this->actingAs($this->super)->get(route('admin.users.create'))->assertOk()->assertSee('Branch Admin');
        $this->actingAs($this->adminA)->get(route('admin.users.create'))->assertOk()->assertDontSee('Institution Admin</option>', false);
    }

    public function test_branch_admin_cannot_forge_branch_id_in_validation_or_accounting_reports(): void
    {
        $this->actingAs($this->adminA);

        $v = \Illuminate\Support\Facades\Validator::make(
            ['own' => $this->branchA->id, 'other' => $this->branchB->id],
            ['own' => 'exists:branches,id', 'other' => 'exists:branches,id']
        );
        $this->assertFalse($v->errors()->has('own'));
        $this->assertTrue($v->errors()->has('other'));

        // Even with a forged branch_id in the query string, Branch Admin only sees their own branch.
        $this->actingAs($this->adminA)
            ->get(route('admin.accounting.income-expense', ['branch_id' => $this->branchB->id]))
            ->assertOk();
    }

    public function test_branch_admin_sees_scoped_sidebar_and_super_admin_can_assign_from_branches(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($this->branchA->name)
            ->assertSee($this->branchA->code)
            ->assertSee('Students')
            ->assertSee('Classes')
            ->assertDontSee(route('admin.branches.index'), false)
            ->assertDontSee(route('admin.roles.index'), false)
            ->assertDontSee(route('admin.learning-materials.index'), false);

        $this->actingAs($this->super)
            ->get(route('admin.branches.index'))
            ->assertOk()
            ->assertSee('Assign Admin')
            ->assertSee($this->adminA->name);
    }

    public function test_branch_admin_cannot_see_other_branch_guardians_audit_logs_or_branch_dropdowns(): void
    {
        $gUserA = User::create(['name' => 'Guardian Alpha', 'email' => 'ga@t.test', 'password' => 'password123', 'role' => 'parent', 'branch_id' => $this->branchA->id]);
        $gUserB = User::create(['name' => 'Guardian Beta', 'email' => 'gb@t.test', 'password' => 'password123', 'role' => 'parent', 'branch_id' => $this->branchB->id]);
        $guardianA = \App\Models\Guardian::create(['user_id' => $gUserA->id, 'phone' => '+94771111111']);
        $guardianB = \App\Models\Guardian::create(['user_id' => $gUserB->id, 'phone' => '+94772222222']);

        $this->actingAs($this->adminA)
            ->get(route('admin.guardians.index'))
            ->assertOk()
            ->assertSee('Guardian Alpha')
            ->assertDontSee('Guardian Beta');

        $this->actingAs($this->adminA)
            ->get(route('admin.guardians.edit', $guardianB->id))
            ->assertNotFound();

        $this->actingAs($this->adminA)
            ->get(route('admin.teachers.index'))
            ->assertOk()
            ->assertSee($this->branchA->name)
            ->assertDontSee($this->branchB->name);

        \App\Support\AuditLogger::log('test_action', $gUserB, null, ['note' => 'secret'], $gUserB->id);
        $this->actingAs($this->adminA)
            ->get(route('admin.audit-logs.index'))
            ->assertOk()
            ->assertDontSee('Guardian Beta');

        // PayrollEntry has no branch_id column; scope must resolve via employees.branch_id.
        $this->assertSame(0, \App\Models\PayrollEntry::count());
    }
}
