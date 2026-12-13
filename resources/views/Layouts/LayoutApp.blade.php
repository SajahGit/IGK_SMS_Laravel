<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    @include('Layouts.LayoutHead')
    <title>@yield('title', 'Dashboard') - IGK School</title>
</head>
<body>
<div class="bg-orb-3"></div>
@php
    $user = auth()->user();
    // [label, route, active pattern, icon]
    $menus = [
        'admin' => [
            'Overview' => [['Dashboard', 'admin.dashboard', 'admin.dashboard', 'grid-1x2-fill']],
            'Manage' => [
                ['Users', 'admin.users.index', 'admin.users.*', 'people'],
                ['Students', 'admin.students.index', 'admin.students.*', 'people-fill'],
                ['Teachers', 'admin.teachers.index', 'admin.teachers.*', 'person-workspace'],
                ['Staff Attendance', 'admin.staff-attendance.index', 'admin.staff-attendance.*', 'person-check-fill'],
                ['HR Employees', 'admin.hr.employees.index', 'admin.hr.employees.*', 'person-vcard'],
                ['Leave Management', 'admin.hr.leaves.index', 'admin.hr.leaves.*', 'calendar2-minus'],
                ['Payroll', 'admin.hr.payroll.index', 'admin.hr.payroll.*', 'cash-coin'],
                ['Transport', 'admin.transport.index', 'admin.transport.*', 'bus-front-fill'],
                ['Hostels', 'admin.hostels.index', 'admin.hostels.*', 'house-door-fill'],
                ['Cafeteria', 'admin.cafeteria.index', 'admin.cafeteria.*', 'cup-hot-fill'],
                ['Inventory', 'admin.inventory.index', 'admin.inventory.*', 'boxes'],
                ['Bulk Import', 'admin.imports.index', 'admin.imports.*', 'file-earmark-arrow-up'],
                ['Guardians', 'admin.guardians.index', 'admin.guardians.*', 'person-hearts'],
                ['Classes', 'admin.classes.index', 'admin.classes.*', 'building'],
                ['Subjects', 'admin.subjects.index', 'admin.subjects.*', 'book-fill'],
                ['Departments', 'admin.departments.index', 'admin.departments.*', 'diagram-3'],
                ['Programs', 'admin.programs.index', 'admin.programs.*', 'mortarboard'],
                ['Curriculum', 'admin.curricula.index', 'admin.curricula.*', 'journal-bookmark'],
                ['Class Subjects', 'admin.class-subjects.index', 'admin.class-subjects.*', 'diagram-3-fill'],
                ['Academic Years', 'admin.academic-years.index', 'admin.academic-years.*', 'calendar-range'],
                ['Terms', 'admin.terms.index', 'admin.terms.*', 'calendar2-week'],
                ['Timetable', 'admin.timetable.index', 'admin.timetable.*', 'calendar-week'],
                ['Attendance', 'admin.attendance.index', 'admin.attendance.*', 'calendar2-check'],
                ['Exams & Results', 'admin.exams.index', 'admin.exams.*', 'journal-check'],
                ['Term Results', 'admin.term-results.index', 'admin.term-results.*', 'trophy'],
                ['Grade Scale', 'admin.grade-scale.edit', 'admin.grade-scale.*', 'sliders'],
                ['Video & PDF Management', 'admin.learning-materials.index', 'admin.learning-materials.*', 'collection-play-fill'],
            ],
            'Library' => [
                ['Dashboard', 'library.dashboard', 'library.dashboard', 'grid-1x2-fill'],
                ['Loans', 'library.loans.index', 'library.loans.*', 'arrow-left-right'],
                ['Copies', 'library.copies.index', 'library.copies.*', 'collection'],
                ['Authors', 'library.authors.index', 'library.authors.*', 'person-lines-fill'],
                ['Categories', 'library.categories.index', 'library.categories.*', 'tags-fill'],
                ['Fines', 'library.fines.index', 'library.fines.*', 'cash-coin'],
            ],
            'Finance' => [
                ['Procurement', 'procurement.orders.index', 'procurement.*', 'cart-check'],
                ['Fee Structures', 'admin.fee-structures.index', 'admin.fee-structures.*', 'cash-stack'],
                ['Invoices & Billing', 'admin.invoices.index', 'admin.invoices.*', 'receipt'],
                ['Record Payment', 'admin.payments.create', 'admin.payments.create', 'credit-card'],
                ['Chart of Accounts', 'admin.accounts.index', 'admin.accounts.*', 'diagram-2'],
                ['Journal Entries', 'admin.journals.index', 'admin.journals.*', 'journal-richtext'],
                ['Trial Balance', 'admin.accounting.trial-balance', 'admin.accounting.trial-balance', 'calculator'],
                ['General Ledger', 'admin.accounting.ledger', 'admin.accounting.ledger', 'journal-text'],
            ],
            'System' => [
                ['Settings', 'admin.settings.index', 'admin.settings.*', 'gear-fill'],
                ['Announcements', 'admin.announcements.index', 'admin.announcements.*', 'megaphone-fill'],
                ['Branches', 'admin.branches.index', 'admin.branches.*', 'buildings'],
                ['Audit Trail', 'admin.audit-logs.index', 'admin.audit-logs.*', 'clock-history'],
            ],
            'Reports' => [
                ['Student Report', 'reports.students', 'reports.students', 'file-earmark-person'],
                ['Enrollment Register', 'reports.enrollment', 'reports.enrollment', 'people-fill'],
                ['Attendance Report', 'reports.attendance', 'reports.attendance', 'calendar2-check'],
                ['Attendance Summary', 'reports.attendance-summary', 'reports.attendance-summary', 'calendar2-range'],
                ['Class Attendance Summary', 'reports.class-attendance', 'reports.class-attendance', 'bar-chart-line'],
                ['Result Report', 'reports.results', 'reports.results', 'trophy'],
                ['Class Result Summary', 'reports.class-result', 'reports.class-result', 'award'],
                ['Subject Performance', 'reports.subject-performance', 'reports.subject-performance', 'graph-up'],
                ['Fee Collection', 'reports.fee-collection', 'reports.fee-collection', 'cash-coin'],
                ['Defaulters List', 'reports.defaulters', 'reports.defaulters', 'exclamation-octagon'],
                ['Student Ledger', 'reports.student-ledger', 'reports.student-ledger', 'journal-text'],
            ],
        ],
        'teacher' => [
            'Overview' => [
                ['Dashboard', 'teacher.dashboard', 'teacher.dashboard', 'grid-1x2-fill'],
                ['My Profile & Attendance', 'teacher.profile', 'teacher.profile*', 'person-badge'],
            ],
            'Teaching' => [
                ['My Classes', 'teacher.classes.index', 'teacher.classes.*', 'easel2-fill'],
                ['Learning Management', 'teacher.lms.index', 'teacher.lms.*', 'book-half'],
                ['My Learning Materials', 'teacher.learning-materials.index', 'teacher.learning-materials.*', 'collection-play-fill'],
                ['My Timetable', 'teacher.timetable.index', 'teacher.timetable.*', 'calendar-week'],
                ['Mark Attendance', 'teacher.attendance.create', 'teacher.attendance.create', 'clipboard2-check-fill'],
                ['Attendance History', 'teacher.attendance.index', 'teacher.attendance.index', 'clock-history'],
                ['Exams & Results', 'teacher.exams.index', 'teacher.exams.*', 'journal-check'],
            ],
            'Reports' => [
                ['Student Report', 'reports.students', 'reports.students*', 'file-earmark-person'],
                ['Attendance Report', 'reports.attendance', 'reports.attendance*', 'calendar2-check'],
                ['Class Attendance Summary', 'reports.class-attendance', 'reports.class-attendance*', 'bar-chart-line'],
                ['Result Report', 'reports.results', 'reports.results*', 'trophy'],
                ['Subject Performance', 'reports.subject-performance', 'reports.subject-performance*', 'graph-up'],
            ],
        ],
        'accountant' => [
            'Overview' => [
                ['Dashboard', 'accountant.dashboard', 'accountant.dashboard', 'grid-1x2-fill'],
                ['My Profile & Attendance', 'my-attendance', 'my-attendance*', 'clock-history'],
            ],
            'Finance' => [
                ['Dashboard', 'accountant.dashboard', 'accountant.dashboard', 'grid-1x2-fill'],
                ['Procurement', 'procurement.orders.index', 'procurement.*', 'cart-check'],
                ['Fee Structures', 'accountant.fee-structures.index', 'accountant.fee-structures.*', 'cash-stack'],
                ['Invoices & Billing', 'accountant.invoices.index', 'accountant.invoices.*', 'receipt'],
                ['Record Payment', 'accountant.payments.create', 'accountant.payments.*', 'credit-card'],
                ['Chart of Accounts', 'admin.accounts.index', 'admin.accounts.*', 'diagram-2'],
                ['Journal Entries', 'admin.journals.index', 'admin.journals.*', 'journal-richtext'],
                ['Trial Balance', 'admin.accounting.trial-balance', 'admin.accounting.trial-balance', 'calculator'],
                ['General Ledger', 'admin.accounting.ledger', 'admin.accounting.ledger', 'journal-text'],
            ],
            'Reports' => [
                ['Fee Collection', 'accountant.reports.fee-collection', 'accountant.reports.fee-collection*', 'cash-coin'],
                ['Defaulters List', 'accountant.reports.defaulters', 'accountant.reports.defaulters*', 'exclamation-octagon'],
                ['Student Ledger', 'accountant.reports.student-ledger', 'accountant.reports.student-ledger*', 'journal-text'],
            ],
            'Payroll & Deductions' => [
                ['Payroll', 'accountant.payroll.index', 'accountant.payroll.*', 'cash-coin'],
                ['Salary Deductions', 'accountant.salary-deductions.index', 'accountant.salary-deductions.*', 'scissors'],
            ],
        ],
        'registrar' => [
            'Overview' => [
                ['Dashboard', 'registrar.dashboard', 'registrar.dashboard', 'grid-1x2-fill'],
                ['My Profile & Attendance', 'my-attendance', 'my-attendance*', 'clock-history'],
            ],
            'Academic administration' => [
                ['Students', 'admin.students.index', 'admin.students.index', 'people-fill'],
                ['Add Student', 'admin.students.create', 'admin.students.create', 'person-plus-fill'],
                ['Guardians', 'admin.guardians.index', 'admin.guardians.*', 'person-hearts'],
                ['Classes', 'admin.classes.index', 'admin.classes.index', 'building'],
                ['Create Class', 'admin.classes.create', 'admin.classes.create', 'building-add'],
                ['Teachers', 'admin.teachers.index', 'admin.teachers.*', 'person-workspace'],
                ['Bulk Import', 'admin.imports.index', 'admin.imports.*', 'file-earmark-arrow-up'],
                ['Departments', 'admin.departments.index', 'admin.departments.*', 'diagram-3'],
                ['Programs', 'admin.programs.index', 'admin.programs.*', 'mortarboard'],
                ['Subjects', 'admin.subjects.index', 'admin.subjects.*', 'book-fill'],
                ['Curriculum', 'admin.curricula.index', 'admin.curricula.*', 'journal-bookmark'],
                ['Academic Years', 'admin.academic-years.index', 'admin.academic-years.*', 'calendar-range'],
                ['Terms', 'admin.terms.index', 'admin.terms.*', 'calendar2-week'],
                ['Class Subjects', 'admin.class-subjects.index', 'admin.class-subjects.*', 'diagram-3-fill'],
                ['Timetable', 'admin.timetable.index', 'admin.timetable.*', 'calendar-week'],
                ['Attendance', 'admin.attendance.index', 'admin.attendance.*', 'calendar2-check'],
                ['Exams & Results', 'admin.exams.index', 'admin.exams.*', 'journal-check'],
                ['Term Results', 'admin.term-results.index', 'admin.term-results.*', 'trophy'],
                ['Grade Scale', 'admin.grade-scale.edit', 'admin.grade-scale.*', 'sliders'],
                ['Announcements', 'admin.announcements.index', 'admin.announcements.*', 'megaphone-fill'],
            ],
            'Academic Reports' => [
                ['Enrollment Register', 'reports.enrollment', 'reports.enrollment*', 'people-fill'],
                ['Attendance Report', 'reports.attendance', 'reports.attendance*', 'calendar2-check'],
                ['Result Report', 'reports.results', 'reports.results*', 'trophy'],
                ['Fee Collection', 'reports.fee-collection', 'reports.fee-collection*', 'cash-coin'],
                ['Student Ledger', 'reports.student-ledger', 'reports.student-ledger*', 'journal-text'],
            ],
        ],
        'librarian' => [
            'Overview' => [
                ['Dashboard', 'library.dashboard', 'library.dashboard', 'grid-1x2-fill'],
                ['My Profile & Attendance', 'my-attendance', 'my-attendance*', 'clock-history'],
            ],
            'Library' => [
                ['Loans', 'library.loans.index', 'library.loans.*', 'arrow-left-right'],
                ['Copies', 'library.copies.index', 'library.copies.*', 'collection'],
                ['Authors', 'library.authors.index', 'library.authors.*', 'person-lines-fill'],
                ['Categories', 'library.categories.index', 'library.categories.*', 'tags-fill'],
                ['Fines', 'library.fines.index', 'library.fines.*', 'cash-coin'],
            ],
        ],
        'student' => [
            'My School' => [
                ['Dashboard', 'student.dashboard', 'student.dashboard', 'grid-1x2-fill'],
                ['My Profile', 'student.profile', 'student.profile*', 'person-badge-fill'],
                ['Class Timetable', 'student.timetable', 'student.timetable', 'calendar-week'],
                ['Learning Management', 'student.lms.index', 'student.lms.*', 'book-half'],
                ['My Learning Materials', 'student.learning-materials.index', 'student.learning-materials.*', 'collection-play-fill'],
                ['My Hostel', 'student.hostel', 'student.hostel', 'house-door-fill'],
                ['Cafeteria', 'student.cafeteria', 'student.cafeteria*', 'cup-hot-fill'],
                ['My Attendance', 'student.attendance', 'student.attendance', 'calendar2-check-fill'],
                ['My Results', 'student.results', 'student.results', 'trophy-fill'],
                ['Report Card', 'student.report-card', 'student.report-card', 'award-fill'],
                ['Academic Transcript', 'student.transcript', 'student.transcript*', 'journal-bookmark-fill'],
                ['Fee Invoices', 'student.invoices', 'student.invoices', 'receipt'],
                ['My Financial Ledger', 'student.ledger', 'student.ledger*', 'journal-text'],
            ],
        ],
        'parent' => [
            'Family' => [
                ['My Children', 'guardian.dashboard', 'guardian.dashboard', 'people-fill'],
                ['Fee Statements', 'guardian.invoices', 'guardian.invoices', 'receipt'],
            ],
        ],
    ];
    $menuRole = match (strtolower($user->role)) {
        'super-admin', 'super admin', 'institution admin', 'branch admin' => 'admin',
        default => strtolower($user->role),
    };
    $menu = $menus[$menuRole] ?? [];
    $menu['Communication'][] = ['Private Messages', 'messages.index', 'messages.*', 'envelope'];
    if ($user->isSuperAdmin()) {
        $menu['System'][] = ['Salary Deductions', 'admin.salary-deductions.index', 'admin.salary-deductions.*', 'scissors'];
        $menu['System'][] = ['Roles & Permissions', 'admin.roles.index', 'admin.roles.*', 'shield-lock-fill'];
    }
    $initial = strtoupper(mb_substr($user->name, 0, 1));
@endphp

<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a href="{{ url('/') }}" class="brand">
            <span class="brand-mark"><i class="bi bi-mortarboard-fill"></i></span>
            <span>
                <div class="brand-name">IGK School</div>
                <div class="brand-sub">MANAGEMENT SYSTEM</div>
            </span>
        </a>

        <nav class="nav-scroll">
            @foreach ($menu as $group => $items)
                @php
                    $groupHeadingShown = false;
                @endphp
                @foreach ($items as [$label, $route, $pattern, $icon])
                    @php
                        $permission = match (true) {
                            str_starts_with($route, 'messages.') || str_starts_with($route, 'admin.salary-deductions.') || str_starts_with($route, 'teacher.profile') || in_array($route, ['my-attendance', 'my-profile'], true) => null,
                            str_starts_with($route, 'reports.') => str_contains($route, 'attendance') ? 'reports.attendance' : (in_array($route, ['reports.fee-collection', 'reports.defaulters', 'reports.student-ledger'], true) ? 'reports.financial' : 'reports.academic'),
                            str_starts_with($route, 'admin.imports.') => 'imports.create',
                            str_starts_with($route, 'admin.staff-attendance.') => 'staff_attendance.read',
                            str_starts_with($route, 'admin.inventory.') => 'inventory.read',
                            str_starts_with($route, 'admin.hr.employees.') || str_starts_with($route, 'admin.hr.leaves.') => 'hr.read',
                            str_starts_with($route, 'admin.hr.payroll.') => 'payroll.read',
                            str_starts_with($route, 'admin.transport.') => 'transport.read',
                            str_starts_with($route, 'library.') => 'library.read',
                            str_starts_with($route, 'procurement.') => 'procurement.read',
                            $menuRole === 'accountant' && in_array($route, ['admin.accounts.index', 'admin.journals.index', 'admin.accounting.trial-balance', 'admin.accounting.ledger'], true) => 'reports.financial',
                            $route === 'admin.users.index' => 'users.read',
                            $route === 'admin.students.index' => 'students.read',
                            $route === 'admin.students.create' => 'students.create',
                            $route === 'admin.guardians.index' => 'guardians.read',
                            $route === 'admin.classes.index' => 'classes.read',
                            $route === 'admin.classes.create' => 'classes.create',
                            $route === 'admin.teachers.index' => 'staff.read',
                            $route === 'admin.departments.index' => 'departments.read',
                            $route === 'admin.programs.index' => 'programs.read',
                            $route === 'admin.subjects.index' => 'subjects.read',
                            $route === 'admin.curricula.index' => 'curriculum.read',
                            $route === 'admin.academic-years.index' => 'academic_years.read',
                            $route === 'admin.terms.index' => 'terms.read',
                            $route === 'admin.class-subjects.index' => 'class_subjects.read',
                            $route === 'admin.timetable.index' => 'timetable.read',
                            $route === 'admin.attendance.index' => 'attendance.read',
                            $route === 'admin.exams.index' => 'exams.read',
                            $route === 'admin.term-results.index' => 'results.read',
                            $route === 'admin.grade-scale.edit' => 'grades.read',
                            $route === 'admin.announcements.index' => 'announcements.read',
                            $route === 'admin.audit-logs.index' => 'audit_logs.read',
                            $route === 'admin.settings.index' => 'settings.read',
                            $route === 'admin.fee-structures.index' => 'fee_structures.read',
                            $route === 'admin.invoices.index' => 'invoices.read',
                            $route === 'admin.payments.create' => 'payments.create',
                            str_starts_with($route, 'admin.') && str_ends_with($route, '.dashboard') => null,
                            default => null,
                        };
                        $roleRoutePrefix = $menuRole === 'parent' ? 'guardian.' : $menuRole.'.';
                        $isSuperAdminOnlyRoute = in_array($route, ['admin.branches.index', 'admin.learning-materials.index'], true);
                        $canSeeRoute = ! ($isSuperAdminOnlyRoute && $user->isBranchAdmin())
                            && (str_starts_with($route, 'messages.')
                                || $user->isSuperAdmin()
                                || ($permission && $user->can($permission))
                                || (! $permission && ($user->isAdmin() || str_starts_with($route, $roleRoutePrefix))));
                    @endphp
                    @if (\Illuminate\Support\Facades\Route::has($route) && $canSeeRoute)
                        @unless ($groupHeadingShown)
                            <div class="nav-group">{{ $group }}</div>
                            @php
                                $groupHeadingShown = true;
                            @endphp
                        @endunless
                        <a class="nav-glass {{ request()->routeIs($pattern) ? 'active' : '' }}" href="{{ route($route) }}">
                            <i class="bi bi-{{ $icon }}"></i><span>{{ $label }}</span>
                        </a>
                    @endif
                @endforeach
            @endforeach
        </nav>

        <div class="user-card">
            <div class="avatar">{{ $initial }}</div>
            <div class="user-meta">
                <div class="user-name" title="{{ $user->name }}">{{ $user->name }}</div>
                <span class="role-pill">{{ $user->role === 'parent' ? 'guardian' : $user->role }}</span>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="m-0">
                @csrf
                <button class="icon-btn" title="Logout" aria-label="Logout"><i class="bi bi-box-arrow-right"></i></button>
            </form>
        </div>
    </aside>
    <div class="sidebar-backdrop" id="sbBackdrop"></div>

    <div class="app-main">
        <header class="topbar no-print">
            <button class="icon-btn menu-btn" data-sidebar-toggle aria-label="Menu"><i class="bi bi-list fs-5"></i></button>
            <div class="flex-grow-1">
                <div class="topbar-title">Hello, {{ explode(' ', trim($user->name))[0] }}</div>
                <div class="topbar-sub">
                    {{ $user->role === 'parent' ? 'Guardian' : $user->role }} portal
                    @if ($user->isBranchAdmin() && ($activeBranch ?? null))
                        &bull; {{ $activeBranch->name }}
                    @endif
                </div>
            </div>
            @if (($branchContextOptions ?? collect())->isNotEmpty())
                <form method="POST" action="{{ route('branch-context') }}" class="d-flex align-items-center gap-1" id="branchContextForm">
                    @csrf
                    <label class="visually-hidden" for="active-branch">Active campus</label>
                    <select class="form-select form-select-sm" id="active-branch" name="branch_id" onchange="this.form.submit()" title="Active campus">
                        @if (\App\Support\BranchContext::canAccessAllBranches($user))
                            <option value="all" @selected($allCampusesSelected ?? false)>All campuses</option>
                        @endif
                        @foreach ($branchContextOptions as $branchOption)
                            <option value="{{ $branchOption->id }}" @selected(($activeBranch?->id ?? null) === $branchOption->id)>{{ $branchOption->name }}</option>
                        @endforeach
                    </select>
                </form>
            @elseif ($activeBranch ?? null)
                <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 d-inline-flex align-items-center gap-1" title="Assigned Campus">
                    <i class="bi bi-building"></i>
                    <span>{{ $activeBranch->name }}@if ($activeBranch->code) ({{ $activeBranch->code }})@endif</span>
                </span>
            @endif
            <span class="topbar-date"><i class="bi bi-calendar3 me-1"></i><time data-live-date data-timezone="{{ config('app.timezone') }}">{{ now()->format('D, d M Y') }}</time></span>
            @if (! in_array(strtolower($user->role), ['student', 'parent'], true))
                <a href="{{ route('my-attendance') }}" class="icon-btn text-decoration-none" title="My Attendance History" aria-label="My Attendance"><i class="bi bi-clock-history"></i></a>
            @endif
            <div class="dropdown">
                <button class="icon-btn position-relative" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications">
                    <i class="bi bi-bell"></i>
                    @if ($user->unreadNotifications()->exists())
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $user->unreadNotifications()->count() }}</span>
                    @endif
                </button>
                <div class="dropdown-menu dropdown-menu-end p-2 notification-dropdown-menu shadow-lg" style="min-width: 330px; max-width: 380px; max-height: 380px; overflow-y: auto;">
                    <div class="d-flex justify-content-between align-items-center px-2 py-1 mb-1 border-bottom border-secondary border-opacity-25">
                        <strong class="small text-uppercase text-secondary">Notifications</strong>
                        <form method="POST" action="{{ route('notifications.read-all') }}">
                            @csrf
                            <button class="btn btn-sm btn-link text-decoration-none p-0 small">Mark all read</button>
                        </form>
                    </div>
                    @forelse ($user->notifications()->latest()->limit(8)->get() as $notification)
                        <form method="POST" action="{{ route('notifications.read', $notification) }}" class="mb-1">
                            @csrf
                            <button class="dropdown-item rounded-2 py-2 px-2 text-wrap text-start {{ $notification->read_at ? 'opacity-75' : 'bg-primary bg-opacity-10' }}">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="fw-semibold small text-body">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                    @if (! $notification->read_at)
                                        <span class="badge bg-primary rounded-pill" style="font-size: 0.65rem;">New</span>
                                    @endif
                                </div>
                                @if (! empty($notification->data['body']))
                                    <span class="d-block small text-secondary mt-1">{{ \Illuminate\Support\Str::limit($notification->data['body'], 95) }}</span>
                                @endif
                                <span class="d-block text-secondary mt-1" style="font-size: 0.7rem;">{{ $notification->created_at?->diffForHumans() }}</span>
                            </button>
                        </form>
                    @empty
                        <div class="text-secondary small text-center px-2 py-3">
                            <i class="bi bi-bell-slash d-block fs-5 mb-1"></i>No notifications yet.
                        </div>
                    @endforelse
                    <div class="border-top border-secondary border-opacity-25 pt-2 mt-1 text-center">
                        <a href="{{ route('notifications.index') }}" class="small text-decoration-none fw-semibold">View all notifications</a>
                    </div>
                </div>
            </div>
            <button class="icon-btn" data-theme-toggle title="Switch theme" aria-label="Switch theme"><i data-theme-icon class="bi bi-sun"></i></button>
        </header>

        <main class="content">
            @if (session('success'))
                <div class="alert alert-success d-flex align-items-center gap-2 no-print" data-autohide>
                    <i class="bi bi-check-circle-fill"></i><span class="flex-grow-1">{{ session('success') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('status'))
                <div class="alert alert-info d-flex align-items-center gap-2 no-print" data-autohide>
                    <i class="bi bi-info-circle-fill"></i><span class="flex-grow-1">{{ session('status') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('warning'))
                <div class="alert alert-warning d-flex align-items-center gap-2 no-print">
                    <i class="bi bi-exclamation-triangle-fill"></i><span class="flex-grow-1">{{ session('warning') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger d-flex align-items-center gap-2 no-print">
                    <i class="bi bi-exclamation-triangle-fill"></i><span class="flex-grow-1">{{ session('error') }}</span>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @php
                $activeAnnouncements = \App\Models\Announcement::activeForUser($user)->take(2)->get();
            @endphp
            @if ($activeAnnouncements->isNotEmpty())
                <div class="mb-3 no-print" id="globalAnnouncementsBar">
                    @foreach ($activeAnnouncements as $announcement)
                        <div class="alert alert-info alert-dismissible fade show d-flex align-items-start gap-3 shadow-sm mb-2 py-2 px-3"
                             data-announcement-id="{{ $announcement->id }}"
                             role="alert">
                            <i class="bi bi-megaphone-fill fs-5 mt-1 text-info flex-shrink-0"></i>
                            <div class="flex-grow-1">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <strong class="fw-semibold">{{ $announcement->title }}</strong>
                                    <span class="badge bg-info bg-opacity-25 text-info-emphasis small">
                                        <i class="bi bi-clock me-1"></i>{{ $announcement->published_at->diffForHumans() }}
                                    </span>
                                </div>
                                <div class="small mt-1 opacity-90" style="line-height: 1.45;">{{ $announcement->body }}</div>
                            </div>
                            <button type="button" class="btn-close dismiss-announcement-btn" data-bs-dismiss="alert" aria-label="Close" data-announcement-id="{{ $announcement->id }}"></button>
                        </div>
                    @endforeach
                </div>
                <script>
                document.addEventListener('DOMContentLoaded', () => {
                    document.querySelectorAll('[data-announcement-id].alert').forEach(el => {
                        const id = el.getAttribute('data-announcement-id');
                        if (id && localStorage.getItem('dismissed_announcement_' + id) === '1') {
                            el.remove();
                        }
                    });
                    document.querySelectorAll('.dismiss-announcement-btn').forEach(btn => {
                        btn.addEventListener('click', () => {
                            const id = btn.getAttribute('data-announcement-id');
                            if (id) localStorage.setItem('dismissed_announcement_' + id, '1');
                        });
                    });
                });
                </script>
            @endif

            @yield('content')
        </main>

        <footer class="app-footer no-print">IGK School Management System &middot; {{ now()->year }}</footer>
    </div>
</div>

<script defer src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script defer src="{{ asset('js/app.js') }}"></script>
</body>
</html>
